<?php
session_start();
require_once __DIR__ . '/common.php';

header('Content-Type: application/json; charset=utf-8');
apiRequireDatabase();

if (($_SESSION['role'] ?? '') !== 'admin') {
    apiResponse(403, ['status' => 'error', 'message' => 'Akses admin diperlukan.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiResponse(405, ['status' => 'error', 'message' => 'Metode request tidak didukung.']);
}

$data = !empty($_POST)
    ? $_POST
    : apiReadJson();
$action = $data['action'] ?? '';

function uploadGambar($existing = null)
{
    if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] === UPLOAD_ERR_NO_FILE) {
        return $existing;
    }
    $file = $_FILES['gambar'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        apiResponse(422, ['status' => 'error', 'message' => 'Upload gambar gagal.']);
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        apiResponse(422, ['status' => 'error', 'message' => 'Ukuran gambar maksimal 2 MB.']);
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        apiResponse(422, ['status' => 'error', 'message' => 'Format gambar harus JPG, PNG, atau WebP.']);
    }
    $directory = dirname(__DIR__, 2) . '/uploads/resep';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        apiResponse(500, ['status' => 'error', 'message' => 'Folder upload belum dapat dibuat.']);
    }
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        apiResponse(500, ['status' => 'error', 'message' => 'Gambar belum dapat disimpan.']);
    }
    return 'uploads/resep/' . $name;
}

if ($action === 'delete') {
    $id = (int) ($data['id'] ?? 0);
    if ($id < 1) {
        apiResponse(422, ['status' => 'error', 'message' => 'ID resep tidak valid.']);
    }
    $statement = mysqli_prepare($GLOBALS['conn'], 'DELETE FROM resep WHERE id = ?');
    mysqli_stmt_bind_param($statement, 'i', $id);
    mysqli_stmt_execute($statement);
    $deleted = mysqli_stmt_affected_rows($statement);
    mysqli_stmt_close($statement);
    if ($deleted !== 1) {
        apiResponse(404, ['status' => 'error', 'message' => 'Resep tidak ditemukan.']);
    }
    apiResponse(200, ['status' => 'success', 'message' => 'Resep berhasil dihapus.']);
}

if (!in_array($action, ['create', 'update'], true)) {
    apiResponse(400, ['status' => 'error', 'message' => 'Aksi tidak dikenali.']);
}

$provinceId = (int) ($data['id_provinsi'] ?? 0);
$name = trim((string) ($data['nama_makanan'] ?? ''));
$description = trim((string) ($data['deskripsi'] ?? ''));
$bahan = isset($data['bahan'])
    ? (is_array($data['bahan']) ? $data['bahan'] : json_decode($data['bahan'], true))
    : [];
$alat = isset($data['alat'])
    ? (is_array($data['alat']) ? $data['alat'] : json_decode($data['alat'], true))
    : [];
$langkah = isset($data['langkah'])
    ? (is_array($data['langkah']) ? $data['langkah'] : json_decode($data['langkah'], true))
    : [];

if ($provinceId < 1 || $name === '' || $description === '' || !$bahan || !$alat || !$langkah) {
    apiResponse(422, ['status' => 'error', 'message' => 'Provinsi, nama, deskripsi, bahan, alat, dan langkah wajib diisi.']);
}

$existingImage = null;
$id = (int) ($data['id'] ?? 0);
if ($action === 'update') {
    if ($id < 1) {
        apiResponse(422, ['status' => 'error', 'message' => 'ID resep tidak valid.']);
    }
    $statement = mysqli_prepare($GLOBALS['conn'], 'SELECT gambar FROM resep WHERE id = ?');
    mysqli_stmt_bind_param($statement, 'i', $id);
    mysqli_stmt_execute($statement);
    mysqli_stmt_bind_result($statement, $existingImage);
    if (!mysqli_stmt_fetch($statement)) {
        mysqli_stmt_close($statement);
        apiResponse(404, ['status' => 'error', 'message' => 'Resep tidak ditemukan.']);
    }
    mysqli_stmt_close($statement);
}

$image = uploadGambar($existingImage);
if (!mysqli_begin_transaction($GLOBALS['conn'])) {
    apiResponse(500, ['status' => 'error', 'message' => 'Transaksi resep belum dapat dimulai.']);
}

if ($action === 'create') {
    $statement = mysqli_prepare($GLOBALS['conn'], 'INSERT INTO resep (id_provinsi, nama_makanan, deskripsi, gambar) VALUES (?, ?, ?, ?)');
    mysqli_stmt_bind_param($statement, 'isss', $provinceId, $name, $description, $image);
    $ok = mysqli_stmt_execute($statement);
    $recipeId = mysqli_insert_id($GLOBALS['conn']);
    mysqli_stmt_close($statement);
} else {
    $statement = mysqli_prepare($GLOBALS['conn'], 'UPDATE resep SET id_provinsi = ?, nama_makanan = ?, deskripsi = ?, gambar = ? WHERE id = ?');
    mysqli_stmt_bind_param($statement, 'isssi', $provinceId, $name, $description, $image, $id);
    $ok = mysqli_stmt_execute($statement);
    $recipeId = $id;
    mysqli_stmt_close($statement);
    if ($ok) {
        foreach (['bahan', 'alat', 'langkah'] as $table) {
            $delete = mysqli_prepare($GLOBALS['conn'], "DELETE FROM {$table} WHERE id_resep = ?");
            mysqli_stmt_bind_param($delete, 'i', $recipeId);
            mysqli_stmt_execute($delete);
            mysqli_stmt_close($delete);
        }
    }
}

if ($ok) {
    foreach (array_values($bahan) as $index => $item) {
        $ingredient = trim(is_array($item) ? (string) ($item['nama'] ?? '') : (string) $item);
        $amount = trim(is_array($item) ? (string) ($item['takaran'] ?? '') : '');
        if ($ingredient === '') {
            $ok = false;
            break;
        }
        $order = $index + 1;
        $statement = mysqli_prepare($GLOBALS['conn'], 'INSERT INTO bahan (id_resep, nama_bahan, takaran, urutan) VALUES (?, ?, ?, ?)');
        mysqli_stmt_bind_param($statement, 'issi', $recipeId, $ingredient, $amount, $order);
        $ok = mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);
    }
}
if ($ok) {
    foreach (array_values($alat) as $index => $item) {
        $tool = trim(is_array($item) ? (string) ($item['nama'] ?? '') : (string) $item);
        if ($tool === '') {
            $ok = false;
            break;
        }
        $order = $index + 1;
        $statement = mysqli_prepare($GLOBALS['conn'], 'INSERT INTO alat (id_resep, nama_alat, urutan) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($statement, 'isi', $recipeId, $tool, $order);
        $ok = mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);
    }
}
if ($ok) {
    foreach (array_values($langkah) as $index => $text) {
        $step = trim(is_array($text) ? (string) ($text['deskripsi'] ?? '') : (string) $text);
        if ($step === '') {
            $ok = false;
            break;
        }
        $order = $index + 1;
        $statement = mysqli_prepare($GLOBALS['conn'], 'INSERT INTO langkah (id_resep, urutan, deskripsi) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($statement, 'iis', $recipeId, $order, $step);
        $ok = mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);
    }
}

if (!$ok) {
    mysqli_rollback($GLOBALS['conn']);
    apiResponse(422, ['status' => 'error', 'message' => 'Bahan, alat, atau langkah berisi data kosong.']);
}
if (!mysqli_commit($GLOBALS['conn'])) {
    mysqli_rollback($GLOBALS['conn']);
    apiResponse(500, ['status' => 'error', 'message' => 'Resep belum dapat disimpan.']);
}

apiResponse(200, ['status' => 'success', 'message' => 'Resep berhasil disimpan.', 'data' => ['id' => $recipeId]]);
