<?php
require_once __DIR__ . '/common.php';

header('Content-Type: application/json; charset=utf-8');
apiRequireDatabase();

$action = $_GET['action'] ?? 'list';

function resepEscapeLike($value)
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
}

if ($action === 'provinces') {
    $result = mysqli_query($GLOBALS['conn'], '
        SELECT p.id, p.nama_provinsi,
               EXISTS (
                   SELECT 1 FROM resep r
                   WHERE r.id_provinsi = p.id AND r.status_verifikasi <> \'perlu_verifikasi\'
               ) AS has_recipes
        FROM provinsi p
        ORDER BY p.nama_provinsi
    ');
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    apiResponse(200, ['status' => 'success', 'data' => $rows]);
}

if ($action === 'detail') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        apiResponse(422, ['status' => 'error', 'message' => 'ID resep tidak valid.']);
    }

    $statement = mysqli_prepare($GLOBALS['conn'], '
        SELECT r.id, r.nama_makanan, r.deskripsi, r.gambar, r.status_verifikasi, r.sumber_referensi,
               p.id AS provinsi_id, p.nama_provinsi
        FROM resep r JOIN provinsi p ON p.id = r.id_provinsi
        WHERE r.id = ? AND r.status_verifikasi <> \'perlu_verifikasi\' LIMIT 1
    ');
    mysqli_stmt_bind_param($statement, 'i', $id);
    mysqli_stmt_execute($statement);
    $result = mysqli_stmt_get_result($statement);
    $recipe = mysqli_fetch_assoc($result);
    mysqli_stmt_close($statement);
    if (!$recipe) {
        apiResponse(404, ['status' => 'error', 'message' => 'Resep tidak ditemukan.']);
    }

    $sections = [];
    foreach (['bahan' => 'nama_bahan', 'alat' => 'nama_alat', 'langkah' => 'deskripsi'] as $table => $column) {
        $order = $table === 'bahan'
            ? 'SELECT id, nama_bahan, takaran, urutan FROM bahan WHERE id_resep = ? ORDER BY urutan, id'
            : ($table === 'alat'
                ? 'SELECT id, nama_alat, urutan FROM alat WHERE id_resep = ? ORDER BY urutan, id'
                : 'SELECT id, urutan, deskripsi FROM langkah WHERE id_resep = ? ORDER BY urutan, id');
        $sectionStatement = mysqli_prepare($GLOBALS['conn'], $order);
        mysqli_stmt_bind_param($sectionStatement, 'i', $id);
        mysqli_stmt_execute($sectionStatement);
        $sectionResult = mysqli_stmt_get_result($sectionStatement);
        $sections[$table] = mysqli_fetch_all($sectionResult, MYSQLI_ASSOC);
        mysqli_stmt_close($sectionStatement);
    }

    $recipe['bahan'] = $sections['bahan'];
    $recipe['alat'] = $sections['alat'];
    $recipe['langkah'] = $sections['langkah'];
    apiResponse(200, ['status' => 'success', 'data' => $recipe]);
}

if ($action === 'list') {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $username = $_SESSION['username'] ?? null;
    $provinceId = filter_input(INPUT_GET, 'province', FILTER_VALIDATE_INT);
    $search = trim((string) ($_GET['q'] ?? ''));
    $where = [];
    $params = [];
    $types = '';

    $favoriteSelect = '';
    if (is_string($username) && $username !== '') {
        $favoriteSelect = ',
                   EXISTS (
                       SELECT 1 FROM favorit f
                       WHERE f.username = ? AND f.id_resep = r.id
                   ) AS is_favorite';
        $types .= 's';
        $params[] = $username;
    }
    if ($provinceId) {
        $where[] = 'r.id_provinsi = ?';
        $types .= 'i';
        $params[] = $provinceId;
    }
    if ($search !== '') {
        $escaped = resepEscapeLike($search);
        $where[] = '(r.nama_makanan LIKE ? ESCAPE "\\\\" OR r.deskripsi LIKE ? ESCAPE "\\\\")';
        $types .= 'ss';
        $pattern = '%' . $escaped . '%';
        $params[] = $pattern;
        $params[] = $pattern;
    }

    $sql = "SELECT r.id, r.nama_makanan, r.deskripsi, r.gambar, r.status_verifikasi, r.sumber_referensi
                   {$favoriteSelect},
                   p.nama_provinsi
            FROM resep r JOIN provinsi p ON p.id = r.id_provinsi
            WHERE r.status_verifikasi <> 'perlu_verifikasi'";
    if ($where) {
        $sql .= ' AND ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY r.nama_makanan LIMIT 500';
    $statement = mysqli_prepare($GLOBALS['conn'], $sql);
    if ($params) {
        mysqli_stmt_bind_param($statement, $types, ...$params);
    }
    mysqli_stmt_execute($statement);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($statement), MYSQLI_ASSOC);
    mysqli_stmt_close($statement);
    apiResponse(200, ['status' => 'success', 'data' => $rows]);
}

apiResponse(404, ['status' => 'error', 'message' => 'Aksi tidak ditemukan.']);
