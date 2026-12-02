<?php
require_once __DIR__ . '/common.php';

apiRequirePost();
apiRequireDatabase();
$data = apiReadJson();
$username = $data['nama'] ?? '';
$password = $data['password'] ?? '';

if (!is_string($username) || !is_string($password) || trim($username) === '' || $password === '') {
    apiResponse(422, ['status' => 'error', 'message' => 'Nama akun dan password admin wajib diisi.']);
}

session_start();
if (
    !isset($_SESSION['admin_gate_verified_until']) ||
    $_SESSION['admin_gate_verified_until'] < time()
) {
    unset($_SESSION['admin_gate_verified_until']);
    apiResponse(403, [
        'status' => 'error',
        'message' => 'Verifikasi akses admin diperlukan sebelum login.'
    ]);
}

$statement = mysqli_prepare($conn, 'SELECT id, username, password_hash FROM admin WHERE username = ? LIMIT 1');
if (!$statement) {
    apiResponse(500, [
        'status' => 'error',
        'message' => 'Tabel akun admin belum tersedia. Jalankan koneksi.php/schema.sql.'
    ]);
}

$username = trim($username);
mysqli_stmt_bind_param($statement, 's', $username);
$querySucceeded = mysqli_stmt_execute($statement);
mysqli_stmt_bind_result($statement, $adminId, $storedUsername, $storedHash);
$adminFound = $querySucceeded && mysqli_stmt_fetch($statement);
mysqli_stmt_close($statement);

if (!$adminFound) {
    apiResponse(401, ['status' => 'error', 'message' => 'Nama akun atau password admin salah.']);
}

$passwordValid = password_verify($password, $storedHash);
if (!$passwordValid && hash_equals((string) $storedHash, $password)) {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        apiResponse(500, ['status' => 'error', 'message' => 'Password akun admin belum dapat diamankan.']);
    }

    $updatePassword = mysqli_prepare(
        $conn,
        'UPDATE admin SET password_hash = ? WHERE id = ? AND password_hash = ?'
    );
    if (!$updatePassword) {
        apiResponse(500, ['status' => 'error', 'message' => 'Password akun admin belum dapat diperbarui.']);
    }
    $adminIdInt = (int) $adminId;
    mysqli_stmt_bind_param($updatePassword, 'sis', $passwordHash, $adminIdInt, $storedHash);
    $passwordUpdated = mysqli_stmt_execute($updatePassword)
        && mysqli_stmt_affected_rows($updatePassword) === 1;
    mysqli_stmt_close($updatePassword);
    if (!$passwordUpdated) {
        apiResponse(409, ['status' => 'error', 'message' => 'Password akun admin berubah. Silakan coba kembali.']);
    }
    $passwordValid = true;
}

if (!$passwordValid) {
    apiResponse(401, ['status' => 'error', 'message' => 'Nama akun atau password admin salah.']);
}

session_regenerate_id(true);
unset($_SESSION['username'], $_SESSION['admin_gate_verified_until']);
$_SESSION['admin_id'] = (int) $adminId;
$_SESSION['admin_username'] = $storedUsername;
$_SESSION['role'] = 'admin';

apiResponse(200, [
    'status' => 'success',
    'message' => 'Login admin berhasil.',
    'redirect' => 'koneksi.php/admin_dashboard.php'
]);
