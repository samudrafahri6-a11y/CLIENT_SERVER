<?php
require_once __DIR__ . '/common.php';

apiRequirePost();
apiRequireDatabase();
$data = apiReadJson();
apiRequireAdminSession();
apiRequireCsrfToken($data);

$gatePassword = $data['gate_password'] ?? '';
$username = $data['nama'] ?? '';
$password = $data['password'] ?? '';
$confirmation = $data['confirmation'] ?? '';

if (
    !is_string($gatePassword) ||
    !is_string($username) ||
    !is_string($password) ||
    !is_string($confirmation)
) {
    apiResponse(422, ['status' => 'error', 'message' => 'Format data admin tidak valid.']);
}

$username = trim($username);
if ($username === '' || strlen($username) > 100) {
    apiResponse(422, ['status' => 'error', 'message' => 'Nama akun wajib diisi (maksimal 100 karakter).']);
}
if (!apiVerifyAdminGatePassword($gatePassword)) {
    apiResponse(401, ['status' => 'error', 'message' => 'Password akses admin salah.']);
}
if (strlen($password) < 8 || strlen($password) > 72) {
    apiResponse(422, ['status' => 'error', 'message' => 'Password akun admin harus 8 sampai 72 karakter.']);
}
if ($password !== $confirmation) {
    apiResponse(422, ['status' => 'error', 'message' => 'Konfirmasi password akun tidak sama.']);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    apiResponse(500, ['status' => 'error', 'message' => 'Password akun admin belum dapat diamankan.']);
}

$statement = mysqli_prepare($conn, 'INSERT INTO admin (username, password_hash) VALUES (?, ?)');
if (!$statement) {
    apiResponse(500, ['status' => 'error', 'message' => 'Akun admin belum dapat dibuat.']);
}
mysqli_stmt_bind_param($statement, 'ss', $username, $passwordHash);
$created = mysqli_stmt_execute($statement);
$errorCode = mysqli_stmt_errno($statement);
mysqli_stmt_close($statement);

if (!$created) {
    if ($errorCode === 1062) {
        apiResponse(409, ['status' => 'error', 'message' => 'Nama akun admin sudah digunakan.']);
    }
    apiResponse(500, ['status' => 'error', 'message' => 'Akun admin belum dapat disimpan.']);
}

apiResponse(201, ['status' => 'success', 'message' => 'Akun admin berhasil ditambahkan.']);
