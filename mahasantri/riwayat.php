<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('mahasantri');

$pageTitle = 'Riwayat Kehadiran';
$pageSubtitle = 'Lihat seluruh riwayat presensi anda';
$activeMenu = 'riwayat';

$mahasantriId = $_SESSION['mahasantri_id'];

$tglMulai = clean($_GET['tgl_mulai'] ?? date('Y-m-01'));
$tglAkhir = clean($_GET['tgl_akhir'] ?? date('Y-m-d'));

$qRiwayat = mysqli_query($koneksi, "
    SELECT p.*, k.nama_kegiatan
    FROM presensi p
    JOIN kegiatan k ON p.kegiatan_id = k.id
    WHERE p.mahasantri_id = $mahasantriId
      AND p.tanggal BETWEEN '$tglMulai' AND '$tglAkhir'
    ORDER BY p.tanggal DESC, p.jam_presensi DESC
");

$qRingkasan = mysqli_query($koneksi, "
    SELECT status, COUNT(*) AS jumlah FROM presensi
    WHERE mahasantri_id = $mahasantriId AND tanggal BETWEEN '$tglMulai' AND '$tglAkhir'
    GROUP BY status
");
$ringkasan = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alpha'=>0];
while ($r = mysqli_fetch_assoc($qRingkasan)) { $ringkasan[$r['status']] = $r['jumlah']; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Kehadiran - Mahasantri</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
    <?php include '_sidebar.php'; ?>
    <div class="main-content">
        <?php include '_topbar.php'; ?>
        <div class="page-body">

            <div class="card">
                <div class="card-header"><h3>🔍 Filter Periode</h3></div>
                <div class="card-body">
                    <form method="GET" class="form-grid">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" name="tgl_mulai" class="form-control" value="<?= htmlspecialchars($tglMulai) ?>">
                        </div>
                        <div class="form-group">
                            <label>Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" class="form-control" value="<?= htmlspecialchars($tglAkhir) ?>">
                        </div>
                        <div class="form-group full">
                            <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="stat-grid">
                <div class="stat-card c-hijau"><div class="stat-ico">✅</div><div><div class="stat-num"><?= $ringkasan['hadir'] ?></div><div class="stat-label">Hadir</div></div></div>
                <div class="stat-card c-emas"><div class="stat-ico">📄</div><div><div class="stat-num"><?= $ringkasan['izin'] ?></div><div class="stat-label">Izin</div></div></div>
                <div class="stat-card c-biru"><div class="stat-ico">🏥</div><div><div class="stat-num"><?= $ringkasan['sakit'] ?></div><div class="stat-label">Sakit</div></div></div>
                <div class="stat-card c-merah"><div class="stat-ico">❌</div><div><div class="stat-num"><?= $ringkasan['alpha'] ?></div><div class="stat-label">Alpha</div></div></div>
            </div>

            <div class="card">
                <div class="card-header"><h3>📋 Riwayat Kehadiran (<?= formatTanggal($tglMulai) ?> - <?= formatTanggal($tglAkhir) ?>)</h3></div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Kegiatan</th><th>Tanggal</th><th>Jam</th><th>Status</th><th>Keterangan</th></tr></thead>
                            <tbody>
                                <?php if (mysqli_num_rows($qRiwayat) === 0): ?>
                                    <tr><td colspan="5" style="text-align:center;color:#999;">Tidak ada riwayat pada periode ini</td></tr>
                                <?php endif; ?>
                                <?php while ($row = mysqli_fetch_assoc($qRiwayat)): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($row['nama_kegiatan']) ?></b></td>
                                    <td><?= formatTanggal($row['tanggal']) ?></td>
                                    <td><?= substr($row['jam_presensi'],0,5) ?></td>
                                    <td><?= badgeStatus($row['status']) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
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
<script src="../assets/js/main.js"></script>
</body>
</html>
