<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (($_SESSION['role'] ?? '') !== 'admin' || !isset($_SESSION['admin_id'])) {
    header('Location: ../Tugas.html');
    exit;
}
if (!$conn) {
    http_response_code(500);
    exit('Koneksi database gagal.');
}

$adminId = (int) $_SESSION['admin_id'];
$statement = mysqli_prepare($conn, 'SELECT username FROM admin WHERE id = ? LIMIT 1');
if (!$statement) {
    http_response_code(500);
    exit('Data admin belum dapat dimuat.');
}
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

if (!isset($_SESSION['admin_accounts_csrf']) || !is_string($_SESSION['admin_accounts_csrf'])) {
    $_SESSION['admin_accounts_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = json_encode(
    $_SESSION['admin_accounts_csrf'],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
$safeUsername = htmlspecialchars($adminUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Admin - Rasa Nusantara</title>
    <link rel="stylesheet" href="../dasboard.html/admin_dashboard.css?v=20261124-2">
    <style>
        .account-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,22rem),1fr)); gap:1rem; }
        .account-form label { display:block; margin:.9rem 0 .35rem; font-weight:700; }
        .account-form input { width:100%; min-height:44px; padding:.7rem; border:1px solid #d8c6b0; border-radius:8px; font:inherit; }
        .account-form button { margin-top:1rem; border:0; border-radius:8px; background:#a34f32; color:#fff; padding:.75rem 1rem; font:inherit; font-weight:700; cursor:pointer; }
        .account-form button:disabled { opacity:.65; cursor:wait; }
        .account-note { color:#665f58; line-height:1.55; }
        .account-status { min-height:1.5rem; margin:.75rem 0 0; color:#a34f32; }
        .account-status.berhasil { color:#287349; }
    </style>
</head>
<body>
    <header class="topbar">
        <div>
            <p class="eyebrow">Rasa Nusantara</p>
            <h1>Pengaturan Akun Admin</h1>
        </div>
        <div class="admin-actions">
            <span>Login sebagai <strong><?= $safeUsername ?></strong></span>
            <a class="logout-button" href="admin_dashboard.php">Dashboard</a>
            <form action="api/admin_logout.php" method="post">
                <button class="logout-button" type="submit">Keluar</button>
            </form>
        </div>
    </header>

    <main class="dashboard">
        <p class="account-note">
            Password akses admin dipakai untuk melewati gerbang sebelum login dan untuk mengizinkan penambahan akun admin.
            Password login setiap akun admin tetap terpisah.
        </p>
        <div class="account-grid">
            <section class="panel">
                <h2>Ganti password akses admin</h2>
                <p class="account-note">Password baru langsung berlaku untuk gerbang login dan penambahan akun admin.</p>
                <form id="accessPasswordForm" class="account-form" action="api/admin_access_update.php">
                    <label for="currentAccessPassword">Password akses saat ini</label>
                    <input id="currentAccessPassword" name="current_password" type="password" autocomplete="current-password" required>

                    <label for="newAccessPassword">Password akses baru</label>
                    <input id="newAccessPassword" name="new_password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>

                    <label for="confirmAccessPassword">Konfirmasi password akses baru</label>
                    <input id="confirmAccessPassword" name="confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>

                    <button type="submit">Simpan password akses</button>
                    <p class="account-status" role="status" aria-live="polite"></p>
                </form>
            </section>

            <section class="panel">
                <h2>Tambah akun admin</h2>
                <p class="account-note">Verifikasi dengan password akses admin. Akun baru memiliki password login masing-masing.</p>
                <form id="createAdminForm" class="account-form" action="api/admin_create.php">
                    <label for="gatePasswordForCreate">Password akses admin</label>
                    <input id="gatePasswordForCreate" name="gate_password" type="password" autocomplete="current-password" required>

                    <label for="newAdminName">Nama akun admin baru</label>
                    <input id="newAdminName" name="nama" type="text" maxlength="100" autocomplete="username" required>

                    <label for="newAdminPassword">Password login akun baru</label>
                    <input id="newAdminPassword" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>

                    <label for="confirmNewAdminPassword">Konfirmasi password akun baru</label>
                    <input id="confirmNewAdminPassword" name="confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>

                    <button type="submit">Tambah akun admin</button>
                    <p class="account-status" role="status" aria-live="polite"></p>
                </form>
            </section>
        </div>
    </main>

    <script>
        const csrfToken = <?= $csrfToken ?>;

        document.querySelectorAll('.account-form').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const button = form.querySelector('button[type="submit"]');
                const status = form.querySelector('.account-status');
                const data = Object.fromEntries(new FormData(form).entries());
                data.csrf_token = csrfToken;
                button.disabled = true;
                status.classList.remove('berhasil');
                status.textContent = 'Sedang memproses...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(data)
                    });
                    const result = await response.json();
                    if (!response.ok || result.status !== 'success') {
                        throw new Error(result.message || 'Permintaan belum dapat diproses.');
                    }
                    form.reset();
                    status.textContent = result.message;
                    status.classList.add('berhasil');
                } catch (error) {
                    status.textContent = error instanceof Error
                        ? error.message
                        : 'Tidak dapat terhubung ke server.';
                } finally {
                    button.disabled = false;
                }
            });
        });
    </script>
</body>
</html>
