<?php
require_once __DIR__ . '/common.php';

apiRequirePost();
apiRequireDatabase();
$data = apiReadJson();
apiRequireAdminSession();
apiRequireCsrfToken($data);

$currentPassword = $data['current_password'] ?? '';
$newPassword = $data['new_password'] ?? '';
$confirmation = $data['confirmation'] ?? '';

if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmation)) {
    apiResponse(422, ['status' => 'error', 'message' => 'Format password tidak valid.']);
}
if (!apiVerifyAdminGatePassword($currentPassword)) {
    apiResponse(401, ['status' => 'error', 'message' => 'Password akses admin saat ini salah.']);
}
if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
    apiResponse(422, ['status' => 'error', 'message' => 'Password baru harus 8 sampai 72 karakter.']);
}
if (hash_equals($currentPassword, $newPassword)) {
    apiResponse(422, ['status' => 'error', 'message' => 'Password baru harus berbeda dari password saat ini.']);
}
if ($newPassword !== $confirmation) {
    apiResponse(422, ['status' => 'error', 'message' => 'Konfirmasi password baru tidak sama.']);
}

$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    apiResponse(500, ['status' => 'error', 'message' => 'Password akses admin belum dapat diamankan.']);
}

$statement = mysqli_prepare($conn, 'UPDATE admin_access SET password_hash = ? WHERE id = 1');
if (!$statement) {
    apiResponse(500, ['status' => 'error', 'message' => 'Password akses admin belum dapat diperbarui.']);
}
mysqli_stmt_bind_param($statement, 's', $passwordHash);
$updated = mysqli_stmt_execute($statement) && mysqli_stmt_affected_rows($statement) === 1;
mysqli_stmt_close($statement);
if (!$updated) {
    apiResponse(500, ['status' => 'error', 'message' => 'Password akses admin belum dapat disimpan.']);
}

apiResponse(200, ['status' => 'success', 'message' => 'Password akses admin berhasil diganti.']);
