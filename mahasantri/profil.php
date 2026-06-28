<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('mahasantri');

$pageTitle = 'Profil Saya';
$pageSubtitle = 'Kelola informasi data diri dan akun anda';
$activeMenu = 'profil';

$mahasantriId = $_SESSION['mahasantri_id'];
$userId = $_SESSION['user_id'];
$error = '';
$success = '';

$qKelompok = mysqli_query($koneksi, "SELECT * FROM kelompok ORDER BY nama_kelompok");

// Update data diri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'update_profil') {
    $noHp = clean($_POST['no_hp']);
    $alamat = clean($_POST['alamat']);

    $stmt = mysqli_prepare($koneksi, "UPDATE mahasantri SET no_hp=?, alamat=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'ssi', $noHp, $alamat, $mahasantriId);
    mysqli_stmt_execute($stmt);
    $success = 'Data diri berhasil diperbarui.';
}

// Update password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'update_password') {
    $passLama = $_POST['password_lama'];
    $passBaru = $_POST['password_baru'];
    $passKonfirmasi = $_POST['password_konfirmasi'];

    $q = mysqli_query($koneksi, "SELECT password FROM users WHERE id=$userId");
    $row = mysqli_fetch_assoc($q);

    if (!password_verify($passLama, $row['password'])) {
        $error = 'Password lama salah.';
    } elseif (strlen($passBaru) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($passBaru !== $passKonfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $hash = password_hash($passBaru, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($koneksi, "UPDATE users SET password=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'si', $hash, $userId);
        mysqli_stmt_execute($stmt);
        $success = 'Password berhasil diperbarui.';
    }
}

$qProfil = mysqli_query($koneksi, "SELECT m.*, k.nama_kelompok FROM mahasantri m LEFT JOIN kelompok k ON m.kelompok_id = k.id WHERE m.id = $mahasantriId");
$profil = mysqli_fetch_assoc($qProfil);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Mahasantri</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
    <?php include '_sidebar.php'; ?>
    <div class="main-content">
        <?php include '_topbar.php'; ?>
        <div class="page-body">

            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

            <div class="card" style="max-width:560px;">
                <div class="card-header"><h3>👤 Data Diri</h3></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="aksi" value="update_profil">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>NIM</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['nim']) ?>" disabled>
                            </div>
                            <div class="form-group">
                                <label>Kelompok</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['nama_kelompok'] ?? '-') ?>" disabled>
                            </div>
                            <div class="form-group full">
                                <label>Nama Lengkap</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($profil['nama_lengkap']) ?>" disabled>
                                <small class="text-muted">Hubungi pengurus jika ingin mengubah nama.</small>
                            </div>
                            <div class="form-group">
                                <label>No. HP</label>
                                <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($profil['no_hp']) ?>">
                            </div>
                            <div class="form-group full">
                                <label>Alamat</label>
                                <input type="text" name="alamat" class="form-control" value="<?= htmlspecialchars($profil['alamat']) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Data Diri</button>
                    </form>
                </div>
            </div>

            <div class="card" style="max-width:560px;">
                <div class="card-header"><h3>🔑 Ubah Password</h3></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="aksi" value="update_password">
                        <div class="form-group">
                            <label>Password Lama</label>
                            <input type="password" name="password_lama" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Password Baru</label>
                            <input type="password" name="password_baru" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Konfirmasi Password Baru</label>
                            <input type="password" name="password_konfirmasi" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Ubah Password</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
