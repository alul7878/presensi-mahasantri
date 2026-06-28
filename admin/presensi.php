<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$pageTitle = 'Input Presensi';
$pageSubtitle = 'Catat kehadiran mahasantri secara manual';
$activeMenu = 'presensi';

$tanggalPilih = clean($_GET['tanggal'] ?? date('Y-m-d'));
$kegiatanPilih = (int) ($_GET['kegiatan_id'] ?? 0);

// Proses simpan presensi massal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = clean($_POST['tanggal']);
    $kegiatan_id = (int) $_POST['kegiatan_id'];
    $statusList = $_POST['status'] ?? [];
    $keteranganList = $_POST['keterangan'] ?? [];
    $jamSekarang = date('H:i:s');

    foreach ($statusList as $mahasantriId => $status) {
        $mahasantriId = (int) $mahasantriId;
        $ket = clean($keteranganList[$mahasantriId] ?? '');

        // INSERT ... ON DUPLICATE KEY UPDATE supaya bisa edit ulang di tanggal yang sama
        $stmt = mysqli_prepare($koneksi, "
            INSERT INTO presensi (mahasantri_id, kegiatan_id, tanggal, jam_presensi, status, keterangan)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), keterangan = VALUES(keterangan), jam_presensi = VALUES(jam_presensi)
        ");
        mysqli_stmt_bind_param($stmt, 'iissss', $mahasantriId, $kegiatan_id, $tanggal, $jamSekarang, $status, $ket);
        mysqli_stmt_execute($stmt);
    }

    setFlash('success', 'Presensi berhasil disimpan untuk tanggal ' . formatTanggal($tanggal) . '.');
    redirect("presensi.php?tanggal=$tanggal&kegiatan_id=$kegiatan_id");
}

$qKegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan WHERE status='aktif' ORDER BY jam_mulai ASC");

$dataMahasantri = [];
if ($kegiatanPilih > 0) {
    $qMhs = mysqli_query($koneksi, "SELECT * FROM mahasantri ORDER BY nama_lengkap ASC");
    while ($m = mysqli_fetch_assoc($qMhs)) {
        // cek apakah sudah ada presensi di tanggal & kegiatan ini
        $stmtCek = mysqli_prepare($koneksi, "SELECT status, keterangan FROM presensi WHERE mahasantri_id=? AND kegiatan_id=? AND tanggal=?");
        mysqli_stmt_bind_param($stmtCek, 'iis', $m['id'], $kegiatanPilih, $tanggalPilih);
        mysqli_stmt_execute($stmtCek);
        $resCek = mysqli_stmt_get_result($stmtCek);
        $existing = mysqli_fetch_assoc($resCek);

        $m['status_existing'] = $existing['status'] ?? 'hadir';
        $m['keterangan_existing'] = $existing['keterangan'] ?? '';
        $dataMahasantri[] = $m;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Presensi - Presensi Mahasantri</title>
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
                <div class="card-header"><h3>📅 Pilih Tanggal & Kegiatan</h3></div>
                <div class="card-body">
                    <form method="GET" class="form-grid">
                        <div class="form-group">
                            <label>Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggalPilih) ?>">
                        </div>
                        <div class="form-group">
                            <label>Kegiatan</label>
                            <select name="kegiatan_id" class="form-control" required>
                                <option value="">- Pilih Kegiatan -</option>
                                <?php while ($k = mysqli_fetch_assoc($qKegiatan)): ?>
                                    <option value="<?= $k['id'] ?>" <?= $kegiatanPilih == $k['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_kegiatan']) ?> (<?= substr($k['jam_mulai'],0,5) ?> - <?= substr($k['jam_selesai'],0,5) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group full">
                            <button type="submit" class="btn btn-primary">Tampilkan Daftar Mahasantri</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($kegiatanPilih > 0): ?>
            <div class="card">
                <div class="card-header">
                    <h3>✅ Presensi - <?= formatTanggal($tanggalPilih) ?></h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tanggalPilih) ?>">
                        <input type="hidden" name="kegiatan_id" value="<?= $kegiatanPilih ?>">
                        <div class="table-wrap">
                            <table class="tbl">
                                <thead>
                                    <tr><th>NIM</th><th>Nama</th><th>Status</th><th>Keterangan</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($dataMahasantri)): ?>
                                        <tr><td colspan="4" style="text-align:center;color:#999;">Belum ada data mahasantri. Tambahkan dulu di menu Data Mahasantri.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($dataMahasantri as $m): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($m['nim']) ?></td>
                                        <td><b><?= htmlspecialchars($m['nama_lengkap']) ?></b></td>
                                        <td>
                                            <select name="status[<?= $m['id'] ?>]" class="form-control">
                                                <option value="hadir" <?= $m['status_existing']=='hadir'?'selected':'' ?>>Hadir</option>
                                                <option value="izin" <?= $m['status_existing']=='izin'?'selected':'' ?>>Izin</option>
                                                <option value="sakit" <?= $m['status_existing']=='sakit'?'selected':'' ?>>Sakit</option>
                                                <option value="alpha" <?= $m['status_existing']=='alpha'?'selected':'' ?>>Alpha</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="keterangan[<?= $m['id'] ?>]" class="form-control" value="<?= htmlspecialchars($m['keterangan_existing']) ?>" placeholder="Opsional">
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (!empty($dataMahasantri)): ?>
                            <div style="margin-top:16px;">
                                <button type="submit" class="btn btn-primary">💾 Simpan Presensi</button>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
