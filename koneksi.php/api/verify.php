<?php
require_once __DIR__ . '/common.php';

apiRequirePost();
apiRequireDatabase();
$data = apiReadJson();

$email = $data['email'] ?? '';
$otp = $data['otp'] ?? '';
if (!is_string($email) || !is_string($otp)) {
    apiResponse(422, ['status' => 'error', 'message' => 'Email dan kode verifikasi wajib diisi.']);
}
$email = strtolower(trim($email));
$otp = trim($otp);
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || !preg_match('/^\d{6}$/D', $otp)) {
    apiResponse(422, ['status' => 'error', 'message' => 'Email atau kode verifikasi tidak valid.']);
}

if (!mysqli_begin_transaction($conn)) {
    apiResponse(500, ['status' => 'error', 'message' => 'Verifikasi belum dapat dimulai.']);
}
$statement = mysqli_prepare($conn, '
    SELECT l.username, l.is_verified, l.otp_code, l.otp_attempts,
           (l.otp_expired_at > UTC_TIMESTAMP()) AS otp_is_unexpired
    FROM login l
    JOIN profil_pengguna p ON p.username = l.username
    WHERE p.email = ?
    LIMIT 1
    FOR UPDATE
');
if (!$statement) {
    error_log('Email verification lookup preparation failed: ' . mysqli_error($conn));
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Verifikasi belum dapat diproses.']);
}
mysqli_stmt_bind_param($statement, 's', $email);
$querySucceeded = mysqli_stmt_execute($statement);
$queryError = $querySucceeded ? '' : mysqli_stmt_error($statement);
$result = $querySucceeded ? mysqli_stmt_get_result($statement) : false;
$account = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($statement);

if (!$querySucceeded) {
    error_log('Email verification lookup execution failed: ' . $queryError);
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Verifikasi belum dapat diproses.']);
}
if (!$account) {
    mysqli_rollback($conn);
    apiResponse(422, ['status' => 'error', 'message' => 'Kode salah atau kedaluwarsa.']);
}
if ((int) $account['is_verified'] === 1) {
    mysqli_rollback($conn);
    apiResponse(200, ['status' => 'success', 'message' => 'Email sudah terverifikasi. Silakan login.']);
}

$attempts = (int) $account['otp_attempts'];
if ($attempts >= 5) {
    mysqli_rollback($conn);
    apiResponse(429, ['status' => 'error', 'message' => 'Batas percobaan tercapai. Minta kode baru untuk mencoba lagi.']);
}
if ((int) $account['otp_is_unexpired'] !== 1 || !is_string($account['otp_code'])) {
    mysqli_rollback($conn);
    apiResponse(422, ['status' => 'error', 'message' => 'Kode salah atau kedaluwarsa.']);
}
if (!password_verify($otp, $account['otp_code'])) {
    $updateAttempts = mysqli_prepare(
        $conn,
        'UPDATE login SET otp_attempts = otp_attempts + 1 WHERE username = ? AND is_verified = 0'
    );
    if (!$updateAttempts) {
        mysqli_rollback($conn);
        apiResponse(500, ['status' => 'error', 'message' => 'Percobaan verifikasi belum dapat dicatat.']);
    }
    mysqli_stmt_bind_param($updateAttempts, 's', $account['username']);
    $attemptsUpdated = mysqli_stmt_execute($updateAttempts)
        && mysqli_stmt_affected_rows($updateAttempts) === 1;
    mysqli_stmt_close($updateAttempts);
    if (!$attemptsUpdated || !mysqli_commit($conn)) {
        mysqli_rollback($conn);
        apiResponse(500, ['status' => 'error', 'message' => 'Percobaan verifikasi belum dapat dicatat.']);
    }
    $attempts++;
    apiResponse(
        $attempts >= 5 ? 429 : 422,
        [
            'status' => 'error',
            'message' => $attempts >= 5
                ? 'Batas percobaan tercapai. Minta kode baru untuk mencoba lagi.'
                : 'Kode salah atau kedaluwarsa.'
        ]
    );
}

$updateVerified = mysqli_prepare(
    $conn,
    'UPDATE login SET is_verified = 1, otp_code = NULL, otp_expired_at = NULL, otp_attempts = 0, otp_sent_at = NULL WHERE username = ? AND is_verified = 0'
);
if (!$updateVerified) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Status verifikasi belum dapat diperbarui.']);
}
mysqli_stmt_bind_param($updateVerified, 's', $account['username']);
$verified = mysqli_stmt_execute($updateVerified) && mysqli_stmt_affected_rows($updateVerified) === 1;
mysqli_stmt_close($updateVerified);
if (!$verified || !mysqli_commit($conn)) {
    mysqli_rollback($conn);
    apiResponse(500, ['status' => 'error', 'message' => 'Status verifikasi belum dapat diperbarui.']);
}

apiResponse(200, ['status' => 'success', 'message' => 'Email berhasil diverifikasi. Silakan login.']);
