<?php
require_once __DIR__ . '/../includes/functions.php';

// Kalau sudah login, langsung arahkan ke dashboard masing-masing
if (isLoggedIn()) {
    if (isRole('admin')) {
        redirect('/presensi-mahasantri/admin/dashboard.php');
    } else {
        redirect('/presensi-mahasantri/mahasantri/dashboard.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id, username, password, role, status FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if (!$user) {
            $error = 'Username tidak ditemukan.';
        } elseif ($user['status'] !== 'aktif') {
            $error = 'Akun anda sedang nonaktif. Silakan hubungi pengurus.';
        } elseif (!password_verify($password, $user['password'])) {
            $error = 'Password yang anda masukkan salah.';
        } else {
            // Login berhasil
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'mahasantri') {
                $q2 = mysqli_prepare($koneksi, "SELECT id, nama_lengkap FROM mahasantri WHERE user_id = ? LIMIT 1");
                mysqli_stmt_bind_param($q2, 'i', $user['id']);
                mysqli_stmt_execute($q2);
                $r2 = mysqli_stmt_get_result($q2);
                $profil = mysqli_fetch_assoc($r2);
                $_SESSION['mahasantri_id'] = $profil['id'] ?? null;
                $_SESSION['nama_lengkap'] = $profil['nama_lengkap'] ?? $user['username'];
                redirect('/presensi-mahasantri/mahasantri/dashboard.php');
            } else {
                $_SESSION['nama_lengkap'] = 'Admin Pengurus';
                redirect('/presensi-mahasantri/admin/dashboard.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Presensi Mahasantri</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-header">
                <div class="icon-circle">🕌</div>
                <h1>Sistem Presensi Mahasantri</h1>
                <p>Manajemen Kehadiran Berbasis Web di Pesantren</p>
            </div>
            <div class="auth-body">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php $flash = getFlash(); if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                </form>

                <div class="akun-demo">
                    <b>Akun Demo (password: password123)</b><br>
                    Admin/Pengurus &nbsp;: <b>admin</b><br>
                    Mahasantri &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <b>A710230001</b>
                </div>
            </div>
        </div>
    </div>
    <script src="../assets/js/main.js"></script>
</body>
</html>
