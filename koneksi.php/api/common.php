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

function apiSendVerificationEmail(string $recipient, string $code): bool
{
    $clientId = trim(getenv('GMAIL_CLIENT_ID') ?: '');
    $clientSecret = trim(getenv('GMAIL_CLIENT_SECRET') ?: '');
    $refreshToken = trim(getenv('GMAIL_REFRESH_TOKEN') ?: '');
    $fromAddress = trim(getenv('MAIL_FROM_ADDRESS') ?: '');
    $fromName = getenv('MAIL_FROM_NAME') ?: 'Rasa Nusantara';

    if (
        $clientId === '' ||
        $clientSecret === '' ||
        $refreshToken === '' ||
        filter_var($recipient, FILTER_VALIDATE_EMAIL) === false ||
        filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false
    ) {
        error_log('Verification email delivery failed: Gmail API OAuth configuration is incomplete or invalid.');
        return false;
    }

    if (!function_exists('curl_init')) {
        error_log('Verification email delivery failed: PHP cURL extension is not enabled.');
        return false;
    }

    $httpPost = static function (string $url, array $headers, string $body): array {
        $curl = curl_init($url);
        if ($curl === false) {
            return ['status' => 0, 'body' => false, 'error' => 'Unable to initialize cURL.'];
        }

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15
        ]);
        $responseBody = curl_exec($curl);
        $error = $responseBody === false ? curl_error($curl) : '';
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return ['status' => $status, 'body' => $responseBody, 'error' => $error];
    };

    $tokenResponse = $httpPost(
        'https://oauth2.googleapis.com/token',
        ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query([
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token'
        ])
    );
    if ($tokenResponse['error'] !== '' || $tokenResponse['body'] === false) {
        error_log('Verification email delivery failed: Gmail OAuth token request failed: ' . $tokenResponse['error']);
        return false;
    }
    if ($tokenResponse['status'] < 200 || $tokenResponse['status'] >= 300) {
        error_log('Verification email delivery failed: Gmail OAuth token request returned HTTP ' . $tokenResponse['status'] . '.');
        return false;
    }

    $tokenData = json_decode($tokenResponse['body'], true);
    $accessToken = is_array($tokenData) ? ($tokenData['access_token'] ?? '') : '';
    if (!is_string($accessToken) || $accessToken === '') {
        error_log('Verification email delivery failed: Gmail OAuth response did not contain an access token.');
        return false;
    }

    $safeCode = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $plainBody = "Kode verifikasi akun Rasa Nusantara: {$code}\nKode berlaku selama 10 menit. Jika Anda tidak mendaftar, abaikan email ini.";
    $htmlBody = '<p>Gunakan kode berikut untuk memverifikasi akun Anda:</p>'
        . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px">'
        . $safeCode
        . '</p><p>Kode berlaku selama 10 menit. Jika Anda tidak mendaftar, abaikan email ini.</p>';
    $boundary = '=_RasaNusantara_' . bin2hex(random_bytes(12));
    $subject = '=?UTF-8?B?' . base64_encode('Kode verifikasi akun Rasa Nusantara') . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $mimeMessage = implode("\r\n", [
        "From: {$encodedFromName} <{$fromAddress}>",
        "To: <{$recipient}>",
        "Subject: {$subject}",
        'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
        '',
        "--{$boundary}",
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($plainBody), 76, "\r\n")),
        "--{$boundary}",
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n")),
        "--{$boundary}--"
    ]);
    $rawMessage = rtrim(strtr(base64_encode($mimeMessage), '+/', '-_'), '=');
    $requestBody = json_encode(['raw' => $rawMessage], JSON_UNESCAPED_SLASHES);
    if (!is_string($requestBody)) {
        error_log('Verification email delivery failed: Gmail message could not be encoded.');
        return false;
    }

    $sendResponse = $httpPost(
        'https://gmail.googleapis.com/gmail/v1/users/me/messages/send',
        [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ],
        $requestBody
    );
    if ($sendResponse['error'] !== '' || $sendResponse['body'] === false) {
        error_log('Verification email delivery failed: Gmail API request failed: ' . $sendResponse['error']);
        return false;
    }
    if ($sendResponse['status'] < 200 || $sendResponse['status'] >= 300) {
        error_log('Verification email delivery failed: Gmail API returned HTTP ' . $sendResponse['status'] . '.');
        return false;
    }

    return true;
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
