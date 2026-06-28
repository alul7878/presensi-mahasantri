<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('mahasantri');

$pageTitle = 'Dashboard';
$pageSubtitle = 'Ringkasan kehadiran anda';
$activeMenu = 'dashboard';

$mahasantriId = $_SESSION['mahasantri_id'];
$bulanIni = date('Y-m');

// Statistik bulan ini
$qStat = mysqli_query($koneksi, "
    SELECT status, COUNT(*) AS jumlah
    FROM presensi
    WHERE mahasantri_id = $mahasantriId AND DATE_FORMAT(tanggal, '%Y-%m') = '$bulanIni'
    GROUP BY status
");
$stat = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alpha'=>0];
while ($r = mysqli_fetch_assoc($qStat)) { $stat[$r['status']] = $r['jumlah']; }

// Kegiatan aktif hari ini & status presensinya
$today = date('Y-m-d');
$qKegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan WHERE status='aktif' ORDER BY jam_mulai ASC");
$kegiatanHariIni = [];
while ($k = mysqli_fetch_assoc($qKegiatan)) {
    $stmt = mysqli_prepare($koneksi, "SELECT status FROM presensi WHERE mahasantri_id=? AND kegiatan_id=? AND tanggal=?");
    mysqli_stmt_bind_param($stmt, 'iis', $mahasantriId, $k['id'], $today);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $existing = mysqli_fetch_assoc($res);
    $k['sudah_presensi'] = $existing ? $existing['status'] : null;
    $kegiatanHariIni[] = $k;
}

// 5 riwayat terbaru
$qRiwayat = mysqli_query($koneksi, "
    SELECT p.*, k.nama_kegiatan FROM presensi p
    JOIN kegiatan k ON p.kegiatan_id = k.id
    WHERE p.mahasantri_id = $mahasantriId
    ORDER BY p.tanggal DESC, p.jam_presensi DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mahasantri</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
    <?php include '_sidebar.php'; ?>
    <div class="main-content">
        <?php include '_topbar.php'; ?>
        <div class="page-body">

            <div class="stat-grid">
                <div class="stat-card c-hijau"><div class="stat-ico">✅</div><div><div class="stat-num"><?= $stat['hadir'] ?></div><div class="stat-label">Hadir Bulan Ini</div></div></div>
                <div class="stat-card c-emas"><div class="stat-ico">📄</div><div><div class="stat-num"><?= $stat['izin'] ?></div><div class="stat-label">Izin</div></div></div>
                <div class="stat-card c-biru"><div class="stat-ico">🏥</div><div><div class="stat-num"><?= $stat['sakit'] ?></div><div class="stat-label">Sakit</div></div></div>
                <div class="stat-card c-merah"><div class="stat-ico">❌</div><div><div class="stat-num"><?= $stat['alpha'] ?></div><div class="stat-label">Alpha</div></div></div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>🗓️ Kegiatan Hari Ini - <?= formatTanggal($today) ?></h3>
                    <a href="presensi.php" class="btn btn-primary btn-sm">Isi Presensi</a>
                </div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Kegiatan</th><th>Jam</th><th>Status Anda</th></tr></thead>
                            <tbody>
                                <?php if (empty($kegiatanHariIni)): ?>
                                    <tr><td colspan="3" style="text-align:center;color:#999;">Belum ada kegiatan aktif</td></tr>
                                <?php endif; ?>
                                <?php foreach ($kegiatanHariIni as $k): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($k['nama_kegiatan']) ?></b></td>
                                    <td><?= substr($k['jam_mulai'],0,5) ?> - <?= substr($k['jam_selesai'],0,5) ?></td>
                                    <td><?= $k['sudah_presensi'] ? badgeStatus($k['sudah_presensi']) : '<span class="text-muted">Belum presensi</span>' ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>🕓 Riwayat Terbaru</h3>
                    <a href="riwayat.php" class="btn btn-outline btn-sm">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Kegiatan</th><th>Tanggal</th><th>Jam</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php if (mysqli_num_rows($qRiwayat) === 0): ?>
                                    <tr><td colspan="4" style="text-align:center;color:#999;">Belum ada riwayat presensi</td></tr>
                                <?php endif; ?>
                                <?php while ($row = mysqli_fetch_assoc($qRiwayat)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama_kegiatan']) ?></td>
                                    <td><?= formatTanggal($row['tanggal']) ?></td>
                                    <td><?= substr($row['jam_presensi'],0,5) ?></td>
                                    <td><?= badgeStatus($row['status']) ?></td>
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
