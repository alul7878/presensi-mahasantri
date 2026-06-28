<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$pageTitle = 'Data Mahasantri';
$pageSubtitle = 'Kelola data akun dan profil mahasantri';
$activeMenu = 'mahasantri';

// ====== PROSES TAMBAH MAHASANTRI ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nim = clean($_POST['nim']);
    $nama = clean($_POST['nama_lengkap']);
    $kelompok_id = (int) $_POST['kelompok_id'];
    $no_hp = clean($_POST['no_hp']);
    $alamat = clean($_POST['alamat']);
    $password = $_POST['password'];

    // Cek apakah NIM/username sudah ada
    $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$nim'");
    if (mysqli_num_rows($cek) > 0) {
        setFlash('error', 'NIM tersebut sudah terdaftar sebagai username.');
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role, status) VALUES (?, ?, 'mahasantri', 'aktif')");
        mysqli_stmt_bind_param($stmt, 'ss', $nim, $hash);
        mysqli_stmt_execute($stmt);
        $userId = mysqli_insert_id($koneksi);

        $stmt2 = mysqli_prepare($koneksi, "INSERT INTO mahasantri (user_id, nim, nama_lengkap, kelompok_id, no_hp, alamat) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt2, 'ississ', $userId, $nim, $nama, $kelompok_id, $no_hp, $alamat);
        mysqli_stmt_execute($stmt2);

        setFlash('success', 'Data mahasantri berhasil ditambahkan.');
    }
    redirect('mahasantri.php');
}

// ====== PROSES EDIT MAHASANTRI ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id = (int) $_POST['id'];
    $nama = clean($_POST['nama_lengkap']);
    $kelompok_id = (int) $_POST['kelompok_id'];
    $no_hp = clean($_POST['no_hp']);
    $alamat = clean($_POST['alamat']);

    $stmt = mysqli_prepare($koneksi, "UPDATE mahasantri SET nama_lengkap=?, kelompok_id=?, no_hp=?, alamat=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'sissi', $nama, $kelompok_id, $no_hp, $alamat, $id);
    mysqli_stmt_execute($stmt);

    // Jika password baru diisi, update juga
    if (!empty($_POST['password_baru'])) {
        $hash = password_hash($_POST['password_baru'], PASSWORD_DEFAULT);
        $qUser = mysqli_query($koneksi, "SELECT user_id FROM mahasantri WHERE id=$id");
        $userId = mysqli_fetch_assoc($qUser)['user_id'];
        $stmt2 = mysqli_prepare($koneksi, "UPDATE users SET password=? WHERE id=?");
        mysqli_stmt_bind_param($stmt2, 'si', $hash, $userId);
        mysqli_stmt_execute($stmt2);
    }

    setFlash('success', 'Data mahasantri berhasil diperbarui.');
    redirect('mahasantri.php');
}

// ====== PROSES HAPUS ======
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $qUser = mysqli_query($koneksi, "SELECT user_id FROM mahasantri WHERE id=$id");
    $row = mysqli_fetch_assoc($qUser);
    if ($row) {
        mysqli_query($koneksi, "DELETE FROM users WHERE id=" . $row['user_id']); // cascade hapus mahasantri & presensi
        setFlash('success', 'Data mahasantri berhasil dihapus.');
    }
    redirect('mahasantri.php');
}

// ====== UBAH STATUS AKTIF/NONAKTIF ======
if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];
    $qUser = mysqli_query($koneksi, "SELECT u.id, u.status FROM users u JOIN mahasantri m ON m.user_id = u.id WHERE m.id=$id");
    $row = mysqli_fetch_assoc($qUser);
    if ($row) {
        $newStatus = $row['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        mysqli_query($koneksi, "UPDATE users SET status='$newStatus' WHERE id=" . $row['id']);
        setFlash('success', 'Status akun berhasil diperbarui.');
    }
    redirect('mahasantri.php');
}

// Ambil data kelompok untuk dropdown
$listKelompok = mysqli_query($koneksi, "SELECT * FROM kelompok ORDER BY nama_kelompok");

// Pencarian
$search = clean($_GET['search'] ?? '');
$whereClause = '';
if ($search !== '') {
    $whereClause = "WHERE m.nama_lengkap LIKE '%$search%' OR m.nim LIKE '%$search%'";
}

$qMahasantri = mysqli_query($koneksi, "
    SELECT m.*, u.status, u.username, k.nama_kelompok
    FROM mahasantri m
    JOIN users u ON m.user_id = u.id
    LEFT JOIN kelompok k ON m.kelompok_id = k.id
    $whereClause
    ORDER BY m.nama_lengkap ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mahasantri - Presensi Mahasantri</title>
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
                    <h3>👥 Daftar Mahasantri</h3>
                    <button class="btn btn-primary btn-sm" onclick="document.getElementById('modalTambah').style.display='flex'">+ Tambah Mahasantri</button>
                </div>
                <div class="card-body">
                    <form method="GET" class="pill-search">
                        <input type="text" name="search" class="form-control" placeholder="Cari nama atau NIM..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-outline btn-sm" type="submit">Cari</button>
                        <?php if ($search !== ''): ?><a href="mahasantri.php" class="btn btn-sm" style="background:#f1f1f1;">Reset</a><?php endif; ?>
                    </form>

                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>NIM</th><th>Nama Lengkap</th><th>Kelompok</th><th>No. HP</th><th>Status</th><th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($qMahasantri) === 0): ?>
                                    <tr><td colspan="6" style="text-align:center; color:#999;">Tidak ada data mahasantri</td></tr>
                                <?php endif; ?>
                                <?php while ($m = mysqli_fetch_assoc($qMahasantri)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($m['nim']) ?></td>
                                    <td><b><?= htmlspecialchars($m['nama_lengkap']) ?></b></td>
                                    <td><?= htmlspecialchars($m['nama_kelompok'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($m['no_hp'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge badge-status-<?= $m['status'] ?>"><?= ucfirst($m['status']) ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-outline btn-sm"
                                                onclick="bukaModalEdit(<?= htmlspecialchars(json_encode($m), ENT_QUOTES) ?>)">Edit</button>
                                            <a href="?toggle=<?= $m['id'] ?>" class="btn btn-sm" style="background:#fff8e1;color:#9a7b16;">
                                                <?= $m['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </a>
                                            <a href="?hapus=<?= $m['id'] ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-confirm="Hapus data mahasantri <?= htmlspecialchars($m['nama_lengkap']) ?>? Semua riwayat presensinya juga akan terhapus.">Hapus</a>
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

<!-- MODAL TAMBAH -->
<div id="modalTambah" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:200; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; border-radius:14px; max-width:520px; width:100%; max-height:90vh; overflow-y:auto;">
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <div class="card-header">
                <h3>Tambah Mahasantri Baru</h3>
                <button type="button" onclick="document.getElementById('modalTambah').style.display='none'" style="border:none;background:none;font-size:18px;cursor:pointer;">✕</button>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>NIM (juga jadi username login)</label>
                        <input type="text" name="nim" class="form-control" required>
                    </div>
                    <div class="form-group full">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Kelompok</label>
                        <select name="kelompok_id" class="form-control">
                            <option value="">- Pilih -</option>
                            <?php mysqli_data_seek($listKelompok, 0); while ($k = mysqli_fetch_assoc($listKelompok)): ?>
                                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kelompok']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>No. HP</label>
                        <input type="text" name="no_hp" class="form-control">
                    </div>
                    <div class="form-group full">
                        <label>Alamat</label>
                        <input type="text" name="alamat" class="form-control">
                    </div>
                    <div class="form-group full">
                        <label>Password Awal</label>
                        <input type="text" name="password" class="form-control" value="password123" required>
                        <small class="text-muted">Bisa diganti mahasantri nanti lewat menu profil.</small>
                    </div>
                </div>
            </div>
            <div class="card-header" style="border-top:1px solid #f0f0f0; border-bottom:none;">
                <button type="button" class="btn btn-sm" style="background:#f1f1f1;" onclick="document.getElementById('modalTambah').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<div id="modalEdit" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:200; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; border-radius:14px; max-width:520px; width:100%; max-height:90vh; overflow-y:auto;">
        <form method="POST" id="formEdit">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="card-header">
                <h3>Edit Data Mahasantri</h3>
                <button type="button" onclick="document.getElementById('modalEdit').style.display='none'" style="border:none;background:none;font-size:18px;cursor:pointer;">✕</button>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>NIM</label>
                        <input type="text" id="edit_nim" class="form-control" disabled>
                    </div>
                    <div class="form-group full">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Kelompok</label>
                        <select name="kelompok_id" id="edit_kelompok" class="form-control">
                            <option value="">- Pilih -</option>
                            <?php mysqli_data_seek($listKelompok, 0); while ($k = mysqli_fetch_assoc($listKelompok)): ?>
                                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kelompok']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>No. HP</label>
                        <input type="text" name="no_hp" id="edit_hp" class="form-control">
                    </div>
                    <div class="form-group full">
                        <label>Alamat</label>
                        <input type="text" name="alamat" id="edit_alamat" class="form-control">
                    </div>
                    <div class="form-group full">
                        <label>Reset Password (opsional)</label>
                        <input type="text" name="password_baru" class="form-control" placeholder="Biarkan kosong jika tidak ingin mengubah">
                    </div>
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
    document.getElementById('edit_nim').value = data.nim;
    document.getElementById('edit_nama').value = data.nama_lengkap;
    document.getElementById('edit_kelompok').value = data.kelompok_id || '';
    document.getElementById('edit_hp').value = data.no_hp || '';
    document.getElementById('edit_alamat').value = data.alamat || '';
    document.getElementById('modalEdit').style.display = 'flex';
}
</script>
</body>
</html>
