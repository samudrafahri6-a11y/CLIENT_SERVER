<?php
require_once __DIR__ . '/common.php';

header('Content-Type: application/json; charset=utf-8');
apiRequireDatabase();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$username = $_SESSION['username'] ?? '';
if (!is_string($username) || $username === '') {
    apiResponse(401, ['status' => 'error', 'message' => 'Silakan login untuk melihat profil.']);
}

$statement = mysqli_prepare($conn, '
    SELECT l.username, l.jenis_kelamin, l.kelompok_umur, l.negara,
           l.provinsi, l.kota_kabupaten, l.kecamatan
    FROM login l
    WHERE l.username = ?
    LIMIT 1
');
if (!$statement) {
    apiResponse(500, ['status' => 'error', 'message' => 'Profil belum dapat dimuat.']);
}
mysqli_stmt_bind_param($statement, 's', $username);
$querySucceeded = mysqli_stmt_execute($statement);
$result = $querySucceeded ? mysqli_stmt_get_result($statement) : false;
$profile = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($statement);

if (!$profile) {
    apiResponse(404, ['status' => 'error', 'message' => 'Data profil tidak ditemukan.']);
}

$location = implode(', ', array_filter([
    $profile['kecamatan'],
    $profile['kota_kabupaten'],
    $profile['provinsi'],
    $profile['negara']
], static function ($part) {
    return $part !== '';
}));

apiResponse(200, [
    'status' => 'success',
    'data' => [
        'nama' => $profile['username'],
        'jenis_kelamin' => $profile['jenis_kelamin'],
        'kelompok_umur' => $profile['kelompok_umur'],
        'lokasi' => $location
    ]
]);
