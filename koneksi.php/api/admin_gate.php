<?php
require_once __DIR__ . '/common.php';

apiRequirePost();
apiRequireDatabase();
$data = apiReadJson();
$password = $data['password'] ?? '';

if (!is_string($password) || $password === '') {
    apiResponse(422, ['status' => 'error', 'message' => 'Password akses admin wajib diisi.']);
}

if (!apiVerifyAdminGatePassword($password)) {
    apiResponse(401, ['status' => 'error', 'message' => 'Password akses admin salah.']);
}

session_start();
session_regenerate_id(true);
unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['role']);
$_SESSION['admin_gate_verified_until'] = time() + 300;

apiResponse(200, [
    'status' => 'success',
    'message' => 'Verifikasi berhasil. Silakan login dengan akun admin.'
]);
