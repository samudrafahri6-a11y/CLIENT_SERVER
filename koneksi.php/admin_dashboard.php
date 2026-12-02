<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../Tugas.html');
    exit;
}

if (!$conn) {
    http_response_code(500);
    exit('Koneksi database gagal.');
}

$statement = mysqli_prepare($conn, 'SELECT username FROM admin WHERE id = ? LIMIT 1');
if (!$statement) {
    http_response_code(500);
    exit('Halaman admin belum dapat dimuat.');
}

$adminId = (int) $_SESSION['admin_id'];
mysqli_stmt_bind_param($statement, 'i', $adminId);
$querySucceeded = mysqli_stmt_execute($statement);
mysqli_stmt_bind_result($statement, $adminUsername);
$adminExists = $querySucceeded && mysqli_stmt_fetch($statement);
mysqli_stmt_close($statement);

if (!$adminExists) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../Tugas.html');
    exit;
}

if (!isset($_SESSION['admin_dashboard_csrf']) || !is_string($_SESSION['admin_dashboard_csrf'])) {
    $_SESSION['admin_dashboard_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $usernameToDelete = $_POST['delete_username'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['admin_dashboard_csrf'], $csrfToken)
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman admin.');
    }

    if (!is_string($usernameToDelete) || trim($usernameToDelete) === '') {
        http_response_code(422);
        exit('Nama pengguna tidak valid.');
    }

    $usernameToDelete = trim($usernameToDelete);
    if (!mysqli_begin_transaction($conn)) {
        http_response_code(500);
        exit('Penghapusan akun belum dapat dimulai.');
    }

    $deleteProfile = mysqli_prepare($conn, 'DELETE FROM profil_pengguna WHERE username = ?');
    $deleteUser = mysqli_prepare($conn, 'DELETE FROM login WHERE username = ?');
    if (!$deleteProfile || !$deleteUser) {
        if ($deleteProfile) {
            mysqli_stmt_close($deleteProfile);
        }
        if ($deleteUser) {
            mysqli_stmt_close($deleteUser);
        }
        mysqli_rollback($conn);
        http_response_code(500);
        exit('Data pengguna belum dapat dihapus.');
    }

    mysqli_stmt_bind_param($deleteProfile, 's', $usernameToDelete);
    $profileDeleteSucceeded = mysqli_stmt_execute($deleteProfile);
    mysqli_stmt_close($deleteProfile);
    if (!$profileDeleteSucceeded) {
        mysqli_stmt_close($deleteUser);
        mysqli_rollback($conn);
        http_response_code(500);
        exit('Data profil pengguna belum dapat dihapus.');
    }

    mysqli_stmt_bind_param($deleteUser, 's', $usernameToDelete);
    $userDeleteSucceeded = mysqli_stmt_execute($deleteUser);
    $deletedUsers = mysqli_stmt_affected_rows($deleteUser);
    mysqli_stmt_close($deleteUser);
    if (!$userDeleteSucceeded) {
        mysqli_rollback($conn);
        http_response_code(500);
        exit('Akun pengguna belum dapat dihapus.');
    }
    if ($deletedUsers !== 1) {
        mysqli_rollback($conn);
        http_response_code(404);
        exit('Akun pengguna tidak ditemukan.');
    }
    if (!mysqli_commit($conn)) {
        mysqli_rollback($conn);
        http_response_code(500);
        exit('Penghapusan akun belum dapat diselesaikan.');
    }

    header('Location: admin_dashboard.php?user_deleted=1');
    exit;
}

header('Cache-Control: no-store, private');
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$safeUsername = $escape($adminUsername);
$usersResult = mysqli_query(
    $conn,
    'SELECT username, jenis_kelamin, kelompok_umur, negara, provinsi, kota_kabupaten, kecamatan, jumlah_login ' .
    'FROM login ORDER BY jumlah_login DESC, username ASC'
);
if (!$usersResult) {
    http_response_code(500);
    exit('Data pengguna belum dapat dimuat.');
}

$genderCounts = [
    'Laki-laki' => 0,
    'Perempuan' => 0,
    'Tidak ingin menyebutkan' => 0,
    'Belum diisi' => 0
];
$ageGroups = [
    'Tidak ingin menyebutkan' => 0,
    'Di bawah 20' => 0,
    '20-25' => 0,
    '26-30' => 0,
    '31-35' => 0,
    '36-40' => 0,
    '41-45' => 0,
    '46-50' => 0,
    '51-55' => 0,
    '56-60' => 0,
    '61+' => 0,
    'Belum diisi' => 0
];
$countryCounts = [];
$userRows = '';
$totalUsers = 0;

while ($user = mysqli_fetch_assoc($usersResult)) {
    $totalUsers++;
    $gender = $user['jenis_kelamin'] !== '' && isset($genderCounts[$user['jenis_kelamin']])
        ? $user['jenis_kelamin']
        : 'Belum diisi';
    $ageGroup = $user['kelompok_umur'] !== '' && isset($ageGroups[$user['kelompok_umur']])
        ? $user['kelompok_umur']
        : 'Belum diisi';
    $country = $user['negara'] !== '' ? $user['negara'] : 'Belum diisi';
    $genderCounts[$gender]++;
    $ageGroups[$ageGroup]++;
    $countryCounts[$country] = ($countryCounts[$country] ?? 0) + 1;

    $location = implode(', ', array_filter([
        $user['kecamatan'],
        $user['kota_kabupaten'],
        $user['provinsi'],
        $user['negara']
    ], static function ($part) {
        return $part !== '';
    }));

    $username = $escape($user['username']);
    $safeGender = $escape($gender);
    $safeAgeGroup = $escape($ageGroup);
    $safeLocation = $escape($location !== '' ? $location : 'Belum diisi');
    $loginCount = (int) $user['jumlah_login'];
    $safeCsrfToken = $escape($_SESSION['admin_dashboard_csrf']);
    $userRows .=
        '<tr><td>' . $username . '</td><td>' . $safeGender . '</td><td>' . $safeAgeGroup .
        '</td><td>' . $safeLocation . '</td><td>' . $loginCount .
        '</td><td><form method="post" action="admin_dashboard.php" onsubmit="return confirm(\'Hapus akun ini beserta data profilnya?\')">' .
        '<input type="hidden" name="csrf_token" value="' . $safeCsrfToken . '">' .
        '<input type="hidden" name="delete_username" value="' . $username . '">' .
        '<button class="delete-user" type="submit">Hapus user</button></form></td></tr>';
}
mysqli_free_result($usersResult);

if ($userRows === '') {
    $userRows = '<tr><td colspan="6" class="empty-state">Belum ada pengguna terdaftar.</td></tr>';
}

$renderChart = static function (array $counts) use ($escape) {
    $total = array_sum($counts);
    $maximum = max(1, max($counts));
    $html = '';
    foreach ($counts as $label => $count) {
        $barWidth = $count > 0 ? max(2, (int) round(($count / $maximum) * 100)) : 0;
        $percentage = $total > 0 ? (int) round(($count / $total) * 100) : 0;
        $html .=
            '<div class="chart-row"><div class="chart-label"><span>' . $escape($label) .
            '</span><strong>' . $count . ' (' . $percentage . '%)</strong></div>' .
            '<div class="chart-track"><span style="width: ' . $barWidth . '%"></span></div></div>';
    }
    return $html;
};

$renderDonut = static function (array $counts) use ($escape) {
    $colors = ['#507288', '#d8893f', '#a34f32', '#b9b1a7'];
    $total = array_sum($counts);
    $radius = 66;
    $circumference = 2 * pi() * $radius;
    $offset = 0;
    $colorIndex = 0;
    $segments = '';
    $legend = '';

    foreach ($counts as $label => $count) {
        $color = $colors[$colorIndex++];
        $segmentLength = $total > 0 ? ($count / $total) * $circumference : 0;
        if ($segmentLength > 0) {
            $dashLength = number_format($segmentLength, 2, '.', '');
            $dashGap = number_format($circumference - $segmentLength, 2, '.', '');
            $dashOffset = number_format(-$offset, 2, '.', '');
            $segments .=
                '<circle cx="100" cy="100" r="' . $radius . '" fill="none" stroke="' . $color .
                '" stroke-width="32" stroke-dasharray="' . $dashLength . ' ' . $dashGap .
                '" stroke-dashoffset="' . $dashOffset . '"></circle>';
            $offset += $segmentLength;
        }

        $percentage = $total > 0 ? (int) round(($count / $total) * 100) : 0;
        $legend .=
            '<li><span class="legend-swatch" style="background-color: ' . $color . '"></span><span>' .
            $escape($label) . '</span><strong>' . $count . ' (' . $percentage . '%)</strong></li>';
    }

    $svg =
        '<svg class="donut-svg" viewBox="0 0 200 200" role="img" aria-labelledby="gender-chart-title">' .
        '<title id="gender-chart-title">Grafik pengguna berdasarkan gender</title>' .
        '<g transform="rotate(-90 100 100)"><circle cx="100" cy="100" r="' . $radius .
        '" fill="none" stroke="#eee8df" stroke-width="32"></circle>' . $segments . '</g>' .
        '<text class="donut-total" x="100" y="96" text-anchor="middle">' . $total .
        '</text><text class="donut-caption" x="100" y="116" text-anchor="middle">pengguna</text></svg>';

    return [$svg, '<ul class="chart-legend">' . $legend . '</ul>'];
};

$renderAgeGraph = static function (array $counts) use ($escape) {
    $displayLabels = [
        'Tidak ingin menyebutkan' => 'Tidak disebut',
        'Di bawah 20' => '<20',
        '20-25' => '20-25',
        '26-30' => '26-30',
        '31-35' => '31-35',
        '36-40' => '36-40',
        '41-45' => '41-45',
        '46-50' => '46-50',
        '51-55' => '51-55',
        '56-60' => '56-60',
        '61+' => '61+',
        'Belum diisi' => 'Belum diisi'
    ];
    $maximum = max(1, max($counts));
    $plotLeft = 48;
    $plotTop = 18;
    $plotWidth = 775;
    $plotHeight = 178;
    $baseline = $plotTop + $plotHeight;
    $slotWidth = $plotWidth / count($counts);
    $barWidth = min(36, $slotWidth * 0.62);
    $svg =
        '<svg class="age-svg" viewBox="0 0 840 270" role="img" aria-labelledby="age-chart-title">' .
        '<title id="age-chart-title">Grafik jumlah pengguna berdasarkan kelompok umur</title>';

    $tickCount = min(4, $maximum);
    for ($line = 0; $line <= $tickCount; $line++) {
        $fraction = $line / $tickCount;
        $y = $baseline - ($fraction * $plotHeight);
        $value = (int) round($maximum * $fraction);
        $svg .=
            '<line class="grid-line" x1="' . $plotLeft . '" y1="' . number_format($y, 2, '.', '') .
            '" x2="' . ($plotLeft + $plotWidth) . '" y2="' . number_format($y, 2, '.', '') . '"></line>' .
            '<text class="axis-label" x="' . ($plotLeft - 8) . '" y="' . number_format($y + 4, 2, '.', '') .
            '" text-anchor="end">' . $value . '</text>';
    }

    foreach ($counts as $label => $count) {
        $index = array_search($label, array_keys($counts), true);
        $center = $plotLeft + ($slotWidth * ($index + 0.5));
        $height = ($count / $maximum) * $plotHeight;
        $x = $center - ($barWidth / 2);
        $y = $baseline - $height;
        $displayLabel = $displayLabels[$label] ?? $label;
        $svg .=
            '<rect class="age-bar" x="' . number_format($x, 2, '.', '') . '" y="' .
            number_format($y, 2, '.', '') . '" width="' . number_format($barWidth, 2, '.', '') .
            '" height="' . number_format($height, 2, '.', '') . '" rx="3"></rect>' .
            '<text class="bar-value" x="' . number_format($center, 2, '.', '') . '" y="' .
            number_format(max($plotTop - 5, $y - 6), 2, '.', '') .
            '" text-anchor="middle">' . $count . '</text>' .
            '<text class="axis-label" x="' . number_format($center, 2, '.', '') . '" y="' .
            ($baseline + 22) . '" text-anchor="middle">' . $escape($displayLabel) . '</text>';
    }

    return $svg . '</svg>';
};

arsort($countryCounts);
$countryCounts = array_slice($countryCounts, 0, 8, true);
if ($countryCounts === []) {
    $countryCounts = ['Belum diisi' => 0];
}
$genderChart = $renderDonut($genderCounts);
$ageChart = $renderAgeGraph($ageGroups);

$dashboardHtml = file_get_contents(__DIR__ . '/../dasboard.html/admin_dashboard.html');
if ($dashboardHtml === false) {
    http_response_code(500);
    exit('Tampilan halaman admin belum dapat dimuat.');
}

$notice = (($_GET['user_deleted'] ?? '') === '1')
    ? '<p class="notice" role="status">Akun dan data profil pengguna berhasil dihapus.</p>'
    : '';
$replacements = [
    '{{ADMIN_USERNAME}}' => $safeUsername,
    '{{TOTAL_USERS}}' => (string) $totalUsers,
    '{{NOTICE}}' => $notice,
    '{{GENDER_CHART}}' => $genderChart[0],
    '{{GENDER_LEGEND}}' => $genderChart[1],
    '{{AGE_CHART}}' => $ageChart,
    '{{COUNTRY_CHART}}' => $renderChart($countryCounts),
    '{{USER_ROWS}}' => $userRows
];

echo str_replace(array_keys($replacements), array_values($replacements), $dashboardHtml);
