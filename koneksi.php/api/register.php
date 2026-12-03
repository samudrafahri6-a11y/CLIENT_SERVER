<?php
require_once __DIR__ . '/common.php';

apiRequirePost();
apiRequireDatabase();
$data = apiReadJson();

$username = $data['nama'] ?? '';
$email = $data['email'] ?? '';
$gender = $data['jenis_kelamin'] ?? '';
$ageGroup = $data['kelompok_umur'] ?? '';
$country = $data['negara'] ?? '';
$province = $data['provinsi'] ?? '';
$regency = $data['kota_kabupaten'] ?? '';
$district = $data['kecamatan'] ?? '';
$password = $data['password'] ?? '';
$confirmation = $data['konfirmasi_password'] ?? '';

if (
    !is_string($username) ||
    !is_string($email) ||
    !is_string($gender) ||
    !is_string($ageGroup) ||
    !is_string($country) ||
    !is_string($province) ||
    !is_string($regency) ||
    !is_string($district) ||
    !is_string($password) ||
    !is_string($confirmation)
) {
    apiResponse(422, [
        'status' => 'error',
        'message' => 'Format data pendaftaran tidak valid.'
    ]);
}

$username = trim($username);
$email = strtolower(trim($email));
$gender = trim($gender);
$ageGroup = trim($ageGroup);
$country = trim($country);
$province = trim($province);
$regency = trim($regency);
$district = trim($district);

if ($username === '' || strlen($username) > 100) {
    apiResponse(422, ['status' => 'error', 'message' => 'Nama pengguna wajib diisi (maksimal 100 karakter).']);
}
if (strlen($email) > 191 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    apiResponse(422, ['status' => 'error', 'message' => 'Masukkan alamat email yang valid.']);
}
if (!in_array($gender, ['Laki-laki', 'Perempuan', 'Tidak ingin menyebutkan'], true)) {
    apiResponse(422, ['status' => 'error', 'message' => 'Pilih gender yang tersedia.']);
}
if (!in_array($ageGroup, ['Tidak ingin menyebutkan', 'Di bawah 20', '20-25', '26-30', '31-35', '36-40', '41-45', '46-50', '51-55', '56-60', '61+'], true)) {
    apiResponse(422, ['status' => 'error', 'message' => 'Pilih kelompok umur yang tersedia.']);
}
if ($country === '' || strlen($country) > 100) {
    apiResponse(422, ['status' => 'error', 'message' => 'Negara wajib dipilih.']);
}
if ($country === 'Indonesia') {
    if ($province === '' || strlen($province) > 150) {
        apiResponse(422, ['status' => 'error', 'message' => 'Provinsi wajib dipilih.']);
    }
    if ($regency === '' || strlen($regency) > 150) {
        apiResponse(422, ['status' => 'error', 'message' => 'Kota/kabupaten wajib dipilih.']);
    }
    if ($district === '' || strlen($district) > 150) {
        apiResponse(422, ['status' => 'error', 'message' => 'Kecamatan wajib dipilih.']);
    }
} else {
    $province = '';
    $regency = '';
    $district = '';
}
if (strlen($password) < 8 || strlen($password) > 72) {
    apiResponse(422, [
        'status' => 'error',
        'message' => 'Periksa kembali data. Password harus 8 sampai 72 karakter.'
    ]);
}
if ($password !== $confirmation) {
    apiResponse(422, ['status' => 'error', 'message' => 'Konfirmasi password tidak sama.']);
}

$checkUsername = mysqli_prepare($conn, 'SELECT username FROM login WHERE username = ? LIMIT 1');
if (!$checkUsername) {
    apiResponse(500, ['status' => 'error', 'message' => 'Pendaftaran belum dapat diproses.']);
}
mysqli_stmt_bind_param($checkUsername, 's', $username);
$usernameCheckSucceeded = mysqli_stmt_execute($checkUsername);
mysqli_stmt_store_result($checkUsername);
$usernameExists = mysqli_stmt_num_rows($checkUsername) > 0;
mysqli_stmt_close($checkUsername);

if (!$usernameCheckSucceeded) {
    apiResponse(500, ['status' => 'error', 'message' => 'Pendaftaran belum dapat diproses.']);
}
if ($usernameExists) {
    apiResponse(409, ['status' => 'error', 'message' => 'Nama pengguna sudah digunakan.']);
}

$checkEmail = mysqli_prepare($conn, 'SELECT username FROM profil_pengguna WHERE email = ? LIMIT 1');
if (!$checkEmail) {
    apiResponse(500, ['status' => 'error', 'message' => 'Pendaftaran belum dapat diproses.']);
}
mysqli_stmt_bind_param($checkEmail, 's', $email);
$emailCheckSucceeded = mysqli_stmt_execute($checkEmail);
mysqli_stmt_store_result($checkEmail);
$emailExists = mysqli_stmt_num_rows($checkEmail) > 0;
mysqli_stmt_close($checkEmail);

if (!$emailCheckSucceeded) {
    apiResponse(500, ['status' => 'error', 'message' => 'Pendaftaran belum dapat diproses.']);
}
if ($emailExists) {
    apiResponse(409, ['status' => 'error', 'message' => 'Alamat email sudah digunakan.']);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    apiResponse(500, ['status' => 'error', 'message' => 'Password belum dapat diproses.']);
}

$otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$otpHash = password_hash($otp, PASSWORD_DEFAULT);
if ($otpHash === false) {
    apiResponse(500, ['status' => 'error', 'message' => 'Kode verifikasi belum dapat dibuat.']);
}
$otpExpiresAt = gmdate('Y-m-d H:i:s', time() + 600);

if (!mysqli_begin_transaction($conn)) {
    apiResponse(500, ['status' => 'error', 'message' => 'Pendaftaran belum dapat dimulai.']);
}
$insertLogin = mysqli_prepare(
    $conn,
    'INSERT INTO login (username, password, jenis_kelamin, kelompok_umur, negara, provinsi, kota_kabupaten, kecamatan, is_verified, otp_code, otp_expired_at, otp_attempts, otp_sent_at, otp_resend_count, otp_resend_window_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, 0, UTC_TIMESTAMP(), 0, UTC_TIMESTAMP())'
);
$insertProfile = mysqli_prepare(
    $conn,
    'INSERT INTO profil_pengguna (username, email, lokasi) VALUES (?, ?, ?)'
);

if (!$insertLogin || !$insertProfile) {
    mysqli_rollback($conn);
    apiResponse(500, [
        'status' => 'error',
        'message' => 'Struktur database belum siap. Jalankan koneksi.php/schema.sql di phpMyAdmin.'
    ]);
}

$lokasiLengkap = implode(', ', array_filter([$district, $regency, $province, $country]));
mysqli_stmt_bind_param(
    $insertLogin,
    'ssssssssss',
    $username,
    $passwordHash,
    $gender,
    $ageGroup,
    $country,
    $province,
    $regency,
    $district,
    $otpHash,
    $otpExpiresAt
);
$loginSaved = mysqli_stmt_execute($insertLogin);

if ($loginSaved) {
    mysqli_stmt_bind_param($insertProfile, 'sss', $username, $email, $lokasiLengkap);
    $profileSaved = mysqli_stmt_execute($insertProfile);
} else {
    $profileSaved = false;
}

$loginError = mysqli_stmt_errno($insertLogin);
$profileError = mysqli_stmt_errno($insertProfile);
mysqli_stmt_close($insertLogin);
mysqli_stmt_close($insertProfile);

if (!$loginSaved || !$profileSaved) {
    mysqli_rollback($conn);
    if ($loginError === 1062) {
        apiResponse(409, [
            'status' => 'error',
            'message' => 'Nama pengguna sudah digunakan.'
        ]);
    }
    if ($profileError === 1062) {
        apiResponse(409, ['status' => 'error', 'message' => 'Alamat email sudah digunakan.']);
    }
    apiResponse(500, ['status' => 'error', 'message' => 'Pendaftaran belum dapat disimpan.']);
}

if (!apiSendVerificationEmail($email, $otp)) {
    mysqli_rollback($conn);
    apiResponse(503, [
        'status' => 'error',
        'message' => 'Email kode verifikasi gagal dikirim. Periksa konfigurasi SMTP lalu coba lagi.'
    ]);
}

if (!mysqli_commit($conn)) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Pendaftaran belum dapat diselesaikan.']);
}
apiResponse(201, [
    'status' => 'success',
    'message' => 'Kode verifikasi telah dikirim ke email Anda.',
    'data' => ['email' => $email]
]);
