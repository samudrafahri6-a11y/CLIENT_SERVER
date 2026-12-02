<?php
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
