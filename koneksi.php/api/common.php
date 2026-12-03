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
    $autoload = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (!is_file($autoload)) {
        error_log('Verification email delivery failed: Composer dependencies are not installed.');
        return false;
    }
    require_once $autoload;

    $host = getenv('SMTP_HOST') ?: '';
    $username = getenv('SMTP_USERNAME') ?: '';
    $password = preg_replace('/\s+/', '', getenv('SMTP_PASSWORD') ?: '');
    $port = filter_var(getenv('SMTP_PORT') ?: '587', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535]
    ]);
    $fromAddress = getenv('MAIL_FROM_ADDRESS') ?: $username;
    $fromName = getenv('MAIL_FROM_NAME') ?: 'Rasa Nusantara';

    if (
        $host === '' ||
        $username === '' ||
        $password === '' ||
        $port === false ||
        filter_var($recipient, FILTER_VALIDATE_EMAIL) === false ||
        filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false
    ) {
        error_log('Verification email delivery failed: SMTP configuration is incomplete or invalid.');
        return false;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $port;
        $mail->Timeout = 10;
        $mail->CharSet = \PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
        $mail->setFrom($fromAddress, $fromName);
        $mail->addAddress($recipient);
        $mail->isHTML(true);
        $mail->Subject = 'Kode verifikasi akun Rasa Nusantara';
        $mail->Body = '<p>Gunakan kode berikut untuk memverifikasi akun Anda:</p>'
            . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px">'
            . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</p><p>Kode berlaku selama 10 menit. Jika Anda tidak mendaftar, abaikan email ini.</p>';
        $mail->AltBody = "Kode verifikasi akun Rasa Nusantara: {$code}\nKode berlaku selama 10 menit.";
        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $error) {
        error_log('Verification email delivery failed: ' . $error->getMessage());
        return false;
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
