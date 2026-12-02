<?php
require_once __DIR__ . '/../koneksi.php';

header('Content-Type: application/json; charset=utf-8');

function apiResponse($httpStatus, array $payload)
{
    http_response_code($httpStatus);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function apiRequirePost()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        apiResponse(405, [
            'status' => 'error',
            'message' => 'Metode request tidak didukung.'
        ]);
    }
}

function apiReadJson()
{
    $rawBody = file_get_contents('php://input');
    $data = json_decode($rawBody, true);

    if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
        apiResponse(400, [
            'status' => 'error',
            'message' => 'Data JSON tidak valid.'
        ]);
    }

    return $data;
}

function apiRequireDatabase()
{
    global $conn;

    if (!$conn) {
        apiResponse(500, [
            'status' => 'error',
            'message' => 'Koneksi database gagal. Periksa environment variables database.'
        ]);
    }
}

function apiRequireAdminSession()
{
    global $conn;

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (($_SESSION['role'] ?? '') !== 'admin' || !isset($_SESSION['admin_id'])) {
        apiResponse(403, ['status' => 'error', 'message' => 'Login admin diperlukan.']);
    }

    $adminId = (int) $_SESSION['admin_id'];
    $statement = mysqli_prepare($conn, 'SELECT id FROM admin WHERE id = ? LIMIT 1');
    if (!$statement) {
        apiResponse(500, ['status' => 'error', 'message' => 'Sesi admin belum dapat diverifikasi.']);
    }
    mysqli_stmt_bind_param($statement, 'i', $adminId);
    $querySucceeded = mysqli_stmt_execute($statement);
    mysqli_stmt_store_result($statement);
    $adminExists = $querySucceeded && mysqli_stmt_num_rows($statement) === 1;
    mysqli_stmt_close($statement);

    if (!$adminExists) {
        $_SESSION = [];
        session_destroy();
        apiResponse(403, ['status' => 'error', 'message' => 'Sesi admin tidak valid. Silakan login kembali.']);
    }
}

function apiRequireCsrfToken(array $data)
{
    $token = $data['csrf_token'] ?? '';
    $expectedToken = $_SESSION['admin_accounts_csrf'] ?? '';

    if (
        !is_string($token) ||
        !is_string($expectedToken) ||
        $expectedToken === '' ||
        !hash_equals($expectedToken, $token)
    ) {
        apiResponse(403, ['status' => 'error', 'message' => 'Permintaan tidak valid. Muat ulang halaman admin.']);
    }
}

function apiVerifyAdminGatePassword($password)
{
    global $conn;

    $statement = mysqli_prepare($conn, 'SELECT password_hash FROM admin_access WHERE id = 1 LIMIT 1');
    if (!$statement) {
        apiResponse(500, [
            'status' => 'error',
            'message' => 'Tabel akses admin belum tersedia. Jalankan koneksi.php/schema.sql.'
        ]);
    }
    $querySucceeded = mysqli_stmt_execute($statement);
    mysqli_stmt_bind_result($statement, $storedHash);
    $gateExists = $querySucceeded && mysqli_stmt_fetch($statement);
    mysqli_stmt_close($statement);

    if (!$gateExists) {
        apiResponse(503, [
            'status' => 'error',
            'message' => 'Akses admin belum disiapkan. Hubungi pengelola sistem.'
        ]);
    }

    if (password_verify($password, $storedHash)) {
        return true;
    }

    if (!hash_equals((string) $storedHash, $password)) {
        return false;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        apiResponse(500, ['status' => 'error', 'message' => 'Password akses admin belum dapat diamankan.']);
    }
    $update = mysqli_prepare(
        $conn,
        'UPDATE admin_access SET password_hash = ? WHERE id = 1 AND password_hash = ?'
    );
    if (!$update) {
        apiResponse(500, ['status' => 'error', 'message' => 'Password akses admin belum dapat diperbarui.']);
    }
    mysqli_stmt_bind_param($update, 'ss', $passwordHash, $storedHash);
    $updated = mysqli_stmt_execute($update) && mysqli_stmt_affected_rows($update) === 1;
    mysqli_stmt_close($update);

    if (!$updated) {
        apiResponse(409, ['status' => 'error', 'message' => 'Password akses admin berubah. Silakan coba kembali.']);
    }

    return true;
}
