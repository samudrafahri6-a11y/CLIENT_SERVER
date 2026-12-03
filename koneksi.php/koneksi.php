<?php
// Load local secrets for XAMPP while keeping host-provided environment variables authoritative.
$envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_file($envFile)) {
    $envLines = file($envFile, FILE_IGNORE_NEW_LINES);
    if ($envLines === false) {
        error_log('Unable to read the application .env file.');
    } else {
        foreach ($envLines as $envLine) {
            $envLine = trim($envLine);
            if ($envLine === '' || $envLine[0] === '#' || !preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $envLine, $matches)) {
                continue;
            }

            $name = $matches[1];
            $value = trim($matches[2]);
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[0] === $value[strlen($value) - 1]) {
                $value = substr($value, 1, -1);
            }
            if (getenv($name) === false) {
                putenv($name . '=' . $value);
                $_ENV[$name] = $value;
            }
        }
    }
}

mysqli_report(MYSQLI_REPORT_OFF);

$getDatabaseEnv = static function (array $names, string $default, bool $allowEmpty = false): string {
    foreach ($names as $name) {
        $value = getenv($name);
        if ($value !== false && ($allowEmpty || $value !== '')) {
            return $value;
        }
    }

    return $default;
};

$host = $getDatabaseEnv(['DB_HOST', 'MYSQLHOST'], 'localhost');
$user = $getDatabaseEnv(['DB_USER', 'MYSQLUSER'], 'root');
$pass = $getDatabaseEnv(['DB_PASSWORD', 'MYSQLPASSWORD'], '', true);
$db = $getDatabaseEnv(['DB_NAME', 'MYSQLDATABASE'], 'roti');
$portValue = $getDatabaseEnv(['DB_PORT', 'MYSQLPORT'], '3306');
$port = filter_var($portValue, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535]
]);

if ($port === false) {
    error_log('Database connection failed: DB_PORT/MYSQLPORT must be between 1 and 65535.');
    $conn = false;
} else {
    $conn = mysqli_connect($host, $user, $pass, $db, $port);
    if (!$conn) {
        error_log('Database connection failed: ' . mysqli_connect_error());
    }
}

if ($conn) {
    mysqli_set_charset($conn, 'utf8mb4');
}
