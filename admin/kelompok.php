<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$pageTitle = 'Kelompok';
$pageSubtitle = 'Kelola pengelompokan mahasantri';
$activeMenu = 'kelompok';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nama = clean($_POST['nama_kelompok']);
    if ($nama !== '') {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kelompok (nama_kelompok) VALUES (?)");
        mysqli_stmt_bind_param($stmt, 's', $nama);
        mysqli_stmt_execute($stmt);
        setFlash('success', 'Kelompok berhasil ditambahkan.');
    }
    redirect('kelompok.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id = (int) $_POST['id'];
    $nama = clean($_POST['nama_kelompok']);
    $stmt = mysqli_prepare($koneksi, "UPDATE kelompok SET nama_kelompok=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'si', $nama, $id);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Kelompok berhasil diperbarui.');
    redirect('kelompok.php');
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM kelompok WHERE id=$id");
    setFlash('success', 'Kelompok berhasil dihapus.');
    redirect('kelompok.php');
}

$qKelompok = mysqli_query($koneksi, "
    SELECT k.*, (SELECT COUNT(*) FROM mahasantri m WHERE m.kelompok_id = k.id) AS jumlah_anggota
    FROM kelompok k ORDER BY k.nama_kelompok ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelompok - Presensi Mahasantri</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
    <?php include '_sidebar.php'; ?>
    <div class="main-content">
        <?php include '_topbar.php'; ?>
        <div class="page-body">

            <?php $flash = getFlash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3>🏷️ Daftar Kelompok</h3>
                    <button class="btn btn-primary btn-sm" onclick="document.getElementById('modalTambah').style.display='flex'">+ Tambah Kelompok</button>
                </div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Nama Kelompok</th><th>Jumlah Anggota</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php if (mysqli_num_rows($qKelompok) === 0): ?>
                                    <tr><td colspan="3" style="text-align:center;color:#999;">Belum ada kelompok</td></tr>
                                <?php endif; ?>
                                <?php while ($k = mysqli_fetch_assoc($qKelompok)): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($k['nama_kelompok']) ?></b></td>
                                    <td><?= $k['jumlah_anggota'] ?> mahasantri</td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-outline btn-sm" onclick="bukaModalEdit(<?= htmlspecialchars(json_encode($k), ENT_QUOTES) ?>)">Edit</button>
                                            <a href="?hapus=<?= $k['id'] ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-confirm="Hapus kelompok ini?">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="modalTambah" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:200; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; border-radius:14px; max-width:420px; width:100%;">
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <div class="card-header"><h3>Tambah Kelompok</h3></div>
            <div class="card-body">
                <div class="form-group">
                    <label>Nama Kelompok</label>
                    <input type="text" name="nama_kelompok" class="form-control" required placeholder="contoh: Kelompok D">
                </div>
            </div>
            <div class="card-header" style="border-top:1px solid #f0f0f0; border-bottom:none;">
                <button type="button" class="btn btn-sm" style="background:#f1f1f1;" onclick="document.getElementById('modalTambah').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEdit" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:200; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; border-radius:14px; max-width:420px; width:100%;">
        <form method="POST">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="card-header"><h3>Edit Kelompok</h3></div>
            <div class="card-body">
                <div class="form-group">
                    <label>Nama Kelompok</label>
                    <input type="text" name="nama_kelompok" id="edit_nama" class="form-control" required>
                </div>
            </div>
            <div class="card-header" style="border-top:1px solid #f0f0f0; border-bottom:none;">
                <button type="button" class="btn btn-sm" style="background:#f1f1f1;" onclick="document.getElementById('modalEdit').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Update</button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
function bukaModalEdit(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nama').value = data.nama_kelompok;
    document.getElementById('modalEdit').style.display = 'flex';
}
</script>
</body>
</html>
