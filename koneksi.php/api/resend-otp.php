<?php
require_once __DIR__ . '/common.php';

apiRequirePost();
apiRequireDatabase();
$data = apiReadJson();

$email = $data['email'] ?? '';
if (!is_string($email)) {
    apiResponse(422, ['status' => 'error', 'message' => 'Masukkan alamat email yang valid.']);
}
$email = strtolower(trim($email));
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 191) {
    apiResponse(422, ['status' => 'error', 'message' => 'Masukkan alamat email yang valid.']);
}

if (!mysqli_begin_transaction($conn)) {
    apiResponse(500, ['status' => 'error', 'message' => 'Permintaan kode baru belum dapat diproses.']);
}
$statement = mysqli_prepare($conn, '
    SELECT l.username, l.is_verified, l.otp_resend_count,
           TIMESTAMPDIFF(SECOND, l.otp_resend_window_at, UTC_TIMESTAMP()) AS resend_window_elapsed,
           IF(
               l.otp_sent_at IS NOT NULL
                   AND TIMESTAMPDIFF(SECOND, l.otp_sent_at, UTC_TIMESTAMP()) < 60,
               60 - TIMESTAMPDIFF(SECOND, l.otp_sent_at, UTC_TIMESTAMP()),
               0
           ) AS wait_seconds
    FROM login l
    JOIN profil_pengguna p ON p.username = l.username
    WHERE p.email = ?
    LIMIT 1
    FOR UPDATE
');
if (!$statement) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Permintaan kode baru belum dapat diproses.']);
}
mysqli_stmt_bind_param($statement, 's', $email);
$querySucceeded = mysqli_stmt_execute($statement);
$result = $querySucceeded ? mysqli_stmt_get_result($statement) : false;
$account = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($statement);
if (!$querySucceeded) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Permintaan kode baru belum dapat diproses.']);
}

if (!$account || (int) $account['is_verified'] === 1) {
    if (!mysqli_commit($conn)) {
        mysqli_rollback($conn);
        apiResponse(500, ['status' => 'error', 'message' => 'Permintaan kode baru belum dapat diproses.']);
    }
    apiResponse(200, [
        'status' => 'success',
        'message' => 'Jika akun tersebut belum terverifikasi, kode baru akan dikirim ke alamat emailnya.'
    ]);
}

$waitSeconds = (int) $account['wait_seconds'];
if ($waitSeconds > 0) {
    mysqli_rollback($conn);
    apiResponse(429, [
        'status' => 'error',
        'message' => "Tunggu {$waitSeconds} detik sebelum meminta kode baru."
    ]);
}
if (
    $account['resend_window_elapsed'] !== null &&
    (int) $account['resend_window_elapsed'] < 3600 &&
    (int) $account['otp_resend_count'] >= 3
) {
    mysqli_rollback($conn);
    apiResponse(429, ['status' => 'error', 'message' => 'Batas kirim ulang tercapai. Coba lagi setelah satu jam.']);
}

$otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$otpHash = password_hash($otp, PASSWORD_DEFAULT);
if ($otpHash === false) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Kode verifikasi belum dapat dibuat.']);
}
$otpExpiresAt = gmdate('Y-m-d H:i:s', time() + 600);
$updateOtp = mysqli_prepare(
    $conn,
    'UPDATE login SET otp_code = ?, otp_expired_at = ?, otp_attempts = 0, otp_sent_at = UTC_TIMESTAMP(), otp_resend_count = IF(otp_resend_window_at IS NULL OR TIMESTAMPDIFF(SECOND, otp_resend_window_at, UTC_TIMESTAMP()) >= 3600, 1, otp_resend_count + 1), otp_resend_window_at = IF(otp_resend_window_at IS NULL OR TIMESTAMPDIFF(SECOND, otp_resend_window_at, UTC_TIMESTAMP()) >= 3600, UTC_TIMESTAMP(), otp_resend_window_at) WHERE username = ? AND is_verified = 0'
);
if (!$updateOtp) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Kode verifikasi belum dapat diperbarui.']);
}
mysqli_stmt_bind_param($updateOtp, 'sss', $otpHash, $otpExpiresAt, $account['username']);
$otpUpdated = mysqli_stmt_execute($updateOtp);
mysqli_stmt_close($updateOtp);
if (!$otpUpdated) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Kode verifikasi belum dapat diperbarui.']);
}
if (!apiSendVerificationEmail($email, $otp)) {
    mysqli_rollback($conn);
    apiResponse(503, ['status' => 'error', 'message' => 'Email kode verifikasi gagal dikirim. Coba lagi nanti.']);
}
if (!mysqli_commit($conn)) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Kode verifikasi belum dapat dikirim.']);
}

apiResponse(200, ['status' => 'success', 'message' => 'Kode verifikasi baru telah dikirim ke email Anda.']);
