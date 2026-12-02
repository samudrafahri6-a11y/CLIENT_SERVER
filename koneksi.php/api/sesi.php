<?php
session_start();
require_once __DIR__ . '/common.php';

header('Content-Type: application/json; charset=utf-8');

apiResponse(200, [
    'status' => 'success',
    'data' => [
        'logged_in' => isset($_SESSION['username']),
        'username' => $_SESSION['username'] ?? null,
        'role' => $_SESSION['role'] ?? 'user'
    ]
]);
