<?php
require_once __DIR__ . '/common.php';

apiRequirePost();
apiRequireDatabase();
$data = apiReadJson();

$username = $data['nama'] ?? '';
$password = $data['password'] ?? '';

if (!is_string($username) || !is_string($password)) {
    apiResponse(422, ['status' => 'error', 'message' => 'Nama dan password wajib diisi.']);
}
$username = trim($username);

if ($username === '' || $password === '') {
    apiResponse(422, ['status' => 'error', 'message' => 'Nama dan password wajib diisi.']);
}

$statement = mysqli_prepare($conn, '
    SELECT l.password, l.is_verified, p.email
    FROM login l
    LEFT JOIN profil_pengguna p ON p.username = l.username
    WHERE l.username = ?
    LIMIT 1
');
if (!$statement) {
    error_log('Login lookup preparation failed: ' . mysqli_error($conn));
    apiResponse(500, ['status' => 'error', 'message' => 'Login belum dapat diproses.']);
}

mysqli_stmt_bind_param($statement, 's', $username);
$querySucceeded = mysqli_stmt_execute($statement);
if (!$querySucceeded) {
    $queryError = mysqli_stmt_error($statement);
    mysqli_stmt_close($statement);
    error_log('Login lookup execution failed: ' . $queryError);
    apiResponse(500, ['status' => 'error', 'message' => 'Login belum dapat diproses.']);
}
$storedEmail = null;
mysqli_stmt_bind_result($statement, $storedPassword, $isVerified, $storedEmail);
$userFound = mysqli_stmt_fetch($statement);
mysqli_stmt_close($statement);

$passwordValid = $userFound && password_verify($password, $storedPassword);
if ($userFound && !$passwordValid && hash_equals((string) $storedPassword, $password)) {
    $passwordValid = true;
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if ($passwordHash !== false) {
        $update = mysqli_prepare($conn, 'UPDATE login SET password = ? WHERE username = ?');
        if ($update) {
            mysqli_stmt_bind_param($update, 'ss', $passwordHash, $username);
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
        }
    }
}

if (!$passwordValid) {
    apiResponse(401, ['status' => 'error', 'message' => 'Nama atau password salah.']);
}
if ((int) $isVerified !== 1) {
    apiResponse(403, [
        'status' => 'error',
        'code' => 'email_not_verified',
        'email' => $storedEmail,
        'message' => 'Email belum diverifikasi. Masukkan kode yang dikirim ke email Anda.'
    ]);
}

$updateLoginCount = mysqli_prepare(
    $conn,
    'UPDATE login SET jumlah_login = jumlah_login + 1 WHERE username = ?'
);
if (!$updateLoginCount) {
    apiResponse(500, ['status' => 'error', 'message' => 'Jumlah login belum dapat dicatat.']);
}
mysqli_stmt_bind_param($updateLoginCount, 's', $username);
$loginCountUpdated = mysqli_stmt_execute($updateLoginCount)
    && mysqli_stmt_affected_rows($updateLoginCount) === 1;
mysqli_stmt_close($updateLoginCount);
if (!$loginCountUpdated) {
    apiResponse(500, ['status' => 'error', 'message' => 'Jumlah login belum dapat dicatat.']);
}

session_start();
session_regenerate_id(true);
$_SESSION['username'] = $username;

apiResponse(200, [
    'status' => 'success',
    'message' => 'Login berhasil.',
    'data' => ['nama' => $username],
    'redirect' => 'Tugas.html'
]);
