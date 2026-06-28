<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$pageTitle = 'Kegiatan';
$pageSubtitle = 'Kelola jenis kegiatan/sesi presensi';
$activeMenu = 'kegiatan';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nama = clean($_POST['nama_kegiatan']);
    $jam_mulai = clean($_POST['jam_mulai']);
    $jam_selesai = clean($_POST['jam_selesai']);
    $keterangan = clean($_POST['keterangan']);
    $createdBy = $_SESSION['user_id'];

    $stmt = mysqli_prepare($koneksi, "INSERT INTO kegiatan (nama_kegiatan, jam_mulai, jam_selesai, keterangan, status, created_by) VALUES (?, ?, ?, ?, 'aktif', ?)");
    mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $jam_mulai, $jam_selesai, $keterangan, $createdBy);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Kegiatan berhasil ditambahkan.');
    redirect('kegiatan.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id = (int) $_POST['id'];
    $nama = clean($_POST['nama_kegiatan']);
    $jam_mulai = clean($_POST['jam_mulai']);
    $jam_selesai = clean($_POST['jam_selesai']);
    $keterangan = clean($_POST['keterangan']);

    $stmt = mysqli_prepare($koneksi, "UPDATE kegiatan SET nama_kegiatan=?, jam_mulai=?, jam_selesai=?, keterangan=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $jam_mulai, $jam_selesai, $keterangan, $id);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Kegiatan berhasil diperbarui.');
    redirect('kegiatan.php');
}

if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];
    $q = mysqli_query($koneksi, "SELECT status FROM kegiatan WHERE id=$id");
    $row = mysqli_fetch_assoc($q);
    if ($row) {
        $newStatus = $row['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        mysqli_query($koneksi, "UPDATE kegiatan SET status='$newStatus' WHERE id=$id");
        setFlash('success', 'Status kegiatan berhasil diperbarui.');
    }
    redirect('kegiatan.php');
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM kegiatan WHERE id=$id");
    setFlash('success', 'Kegiatan berhasil dihapus.');
    redirect('kegiatan.php');
}

$qKegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan ORDER BY jam_mulai ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kegiatan - Presensi Mahasantri</title>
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
                    <h3>🗓️ Daftar Kegiatan</h3>
                    <button class="btn btn-primary btn-sm" onclick="document.getElementById('modalTambah').style.display='flex'">+ Tambah Kegiatan</button>
                </div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                                <tr><th>Nama Kegiatan</th><th>Jam Mulai</th><th>Jam Selesai</th><th>Keterangan</th><th>Status</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($qKegiatan) === 0): ?>
                                    <tr><td colspan="6" style="text-align:center;color:#999;">Belum ada kegiatan</td></tr>
                                <?php endif; ?>
                                <?php while ($k = mysqli_fetch_assoc($qKegiatan)): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($k['nama_kegiatan']) ?></b></td>
                                    <td><?= substr($k['jam_mulai'], 0, 5) ?></td>
                                    <td><?= substr($k['jam_selesai'], 0, 5) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($k['keterangan']) ?></td>
                                    <td><span class="badge badge-status-<?= $k['status'] ?>"><?= ucfirst($k['status']) ?></span></td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-outline btn-sm" onclick="bukaModalEdit(<?= htmlspecialchars(json_encode($k), ENT_QUOTES) ?>)">Edit</button>
                                            <a href="?toggle=<?= $k['id'] ?>" class="btn btn-sm" style="background:#fff8e1;color:#9a7b16;"><?= $k['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></a>
                                            <a href="?hapus=<?= $k['id'] ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-confirm="Hapus kegiatan ini? Riwayat presensi terkait juga akan terhapus.">Hapus</a>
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
    <div style="background:#fff; border-radius:14px; max-width:480px; width:100%;">
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <div class="card-header"><h3>Tambah Kegiatan</h3></div>
            <div class="card-body">
                <div class="form-group">
                    <label>Nama Kegiatan</label>
                    <input type="text" name="nama_kegiatan" class="form-control" required placeholder="contoh: Sholat Subuh Berjamaah">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Jam Mulai</label>
                        <input type="time" name="jam_mulai" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Jam Selesai</label>
                        <input type="time" name="jam_selesai" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <input type="text" name="keterangan" class="form-control">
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
    <div style="background:#fff; border-radius:14px; max-width:480px; width:100%;">
        <form method="POST">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="card-header"><h3>Edit Kegiatan</h3></div>
            <div class="card-body">
                <div class="form-group">
                    <label>Nama Kegiatan</label>
                    <input type="text" name="nama_kegiatan" id="edit_nama" class="form-control" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Jam Mulai</label>
                        <input type="time" name="jam_mulai" id="edit_mulai" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Jam Selesai</label>
                        <input type="time" name="jam_selesai" id="edit_selesai" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <input type="text" name="keterangan" id="edit_keterangan" class="form-control">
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
    document.getElementById('edit_nama').value = data.nama_kegiatan;
    document.getElementById('edit_mulai').value = data.jam_mulai;
    document.getElementById('edit_selesai').value = data.jam_selesai;
    document.getElementById('edit_keterangan').value = data.keterangan || '';
    document.getElementById('modalEdit').style.display = 'flex';
}
</script>
</body>
</html>
