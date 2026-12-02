<?php
session_start();
require_once __DIR__ . '/common.php';

header('Content-Type: application/json; charset=utf-8');
apiRequireDatabase();

$username = $_SESSION['username'] ?? null;
if (!is_string($username) || $username === '') {
    apiResponse(401, ['status' => 'error', 'message' => 'Silakan login untuk menggunakan favorit.']);
}

$action = $_GET['action'] ?? '';

if ($action === 'toggle') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        $data = apiReadJson();
        $id = (int) ($data['id'] ?? 0);
    }
    if ($id < 1) {
        apiResponse(422, ['status' => 'error', 'message' => 'ID resep tidak valid.']);
    }
    $check = mysqli_prepare($GLOBALS['conn'], 'SELECT 1 FROM favorit WHERE username = ? AND id_resep = ?');
    mysqli_stmt_bind_param($check, 'si', $username, $id);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);
    $exists = mysqli_stmt_num_rows($check) > 0;
    mysqli_stmt_close($check);

    if ($exists) {
        $statement = mysqli_prepare($GLOBALS['conn'], 'DELETE FROM favorit WHERE username = ? AND id_resep = ?');
        mysqli_stmt_bind_param($statement, 'si', $username, $id);
        mysqli_stmt_execute($statement);
        $favorite = false;
    } else {
        $statement = mysqli_prepare($GLOBALS['conn'], 'INSERT IGNORE INTO favorit (username, id_resep) VALUES (?, ?)');
        mysqli_stmt_bind_param($statement, 'si', $username, $id);
        mysqli_stmt_execute($statement);
        $favorite = mysqli_stmt_affected_rows($statement) === 1;
    }
    mysqli_stmt_close($statement);
    apiResponse(200, ['status' => 'success', 'data' => ['favorite' => $favorite]]);
}

if ($action === 'list') {
    $statement = mysqli_prepare($GLOBALS['conn'], '
        SELECT r.id, r.nama_makanan, r.deskripsi, r.gambar, p.nama_provinsi
        FROM favorit f
        JOIN resep r ON r.id = f.id_resep
        JOIN provinsi p ON p.id = r.id_provinsi
        WHERE f.username = ?
        ORDER BY f.dibuat_pada DESC
    ');
    mysqli_stmt_bind_param($statement, 's', $username);
    mysqli_stmt_execute($statement);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($statement), MYSQLI_ASSOC);
    mysqli_stmt_close($statement);
    apiResponse(200, ['status' => 'success', 'data' => $rows]);
}

apiResponse(400, ['status' => 'error', 'message' => 'Aksi tidak dikenali.']);
