<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$pageTitle = 'Dashboard';
$pageSubtitle = 'Ringkasan kehadiran mahasantri hari ini';
$activeMenu = 'dashboard';

$today = date('Y-m-d');

// Total mahasantri aktif
$qTotal = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM mahasantri");
$totalMahasantri = mysqli_fetch_assoc($qTotal)['total'];

// Total kegiatan aktif
$qKegiatan = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kegiatan WHERE status='aktif'");
$totalKegiatan = mysqli_fetch_assoc($qKegiatan)['total'];

// Presensi hari ini berdasar status
$qHadirHariIni = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM presensi WHERE tanggal = '$today' AND status='hadir'");
$hadirHariIni = mysqli_fetch_assoc($qHadirHariIni)['total'];

$qTidakHadirHariIni = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM presensi WHERE tanggal = '$today' AND status != 'hadir'");
$tidakHadirHariIni = mysqli_fetch_assoc($qTidakHadirHariIni)['total'];

// Rekap presensi terakhir (10 terbaru)
$qTerbaru = mysqli_query($koneksi, "
    SELECT p.*, m.nama_lengkap, m.nim, k.nama_kegiatan
    FROM presensi p
    JOIN mahasantri m ON p.mahasantri_id = m.id
    JOIN kegiatan k ON p.kegiatan_id = k.id
    ORDER BY p.created_at DESC
    LIMIT 10
");

// Kegiatan aktif untuk hari ini
$qKegiatanList = mysqli_query($koneksi, "SELECT * FROM kegiatan WHERE status='aktif' ORDER BY jam_mulai ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Presensi Mahasantri</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
        <?php include '_topbar.php'; ?>

        <div class="page-body">

            <div class="stat-grid">
                <div class="stat-card c-hijau">
                    <div class="stat-ico">👥</div>
                    <div>
                        <div class="stat-num"><?= $totalMahasantri ?></div>
                        <div class="stat-label">Total Mahasantri</div>
                    </div>
                </div>
                <div class="stat-card c-emas">
                    <div class="stat-ico">🗓️</div>
                    <div>
                        <div class="stat-num"><?= $totalKegiatan ?></div>
                        <div class="stat-label">Kegiatan Aktif</div>
                    </div>
                </div>
                <div class="stat-card c-biru">
                    <div class="stat-ico">✅</div>
                    <div>
                        <div class="stat-num"><?= $hadirHariIni ?></div>
                        <div class="stat-label">Hadir Hari Ini</div>
                    </div>
                </div>
                <div class="stat-card c-merah">
                    <div class="stat-ico">⚠️</div>
                    <div>
                        <div class="stat-num"><?= $tidakHadirHariIni ?></div>
                        <div class="stat-label">Izin/Sakit/Alpha Hari Ini</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>🗓️ Jadwal Kegiatan Aktif</h3>
                    <a href="kegiatan.php" class="btn btn-outline btn-sm">Kelola Kegiatan</a>
                </div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                                <tr><th>Nama Kegiatan</th><th>Jam Mulai</th><th>Jam Selesai</th><th>Keterangan</th></tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($qKegiatanList) === 0): ?>
                                    <tr><td colspan="4" style="text-align:center; color:#999;">Belum ada kegiatan aktif</td></tr>
                                <?php endif; ?>
                                <?php while ($k = mysqli_fetch_assoc($qKegiatanList)): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($k['nama_kegiatan']) ?></b></td>
                                    <td><?= substr($k['jam_mulai'], 0, 5) ?> WIB</td>
                                    <td><?= substr($k['jam_selesai'], 0, 5) ?> WIB</td>
                                    <td class="text-muted"><?= htmlspecialchars($k['keterangan']) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>🕓 Riwayat Presensi Terbaru</h3>
                    <a href="rekap.php" class="btn btn-outline btn-sm">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                                <tr><th>Nama</th><th>NIM</th><th>Kegiatan</th><th>Tanggal</th><th>Jam</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($qTerbaru) === 0): ?>
                                    <tr><td colspan="6" style="text-align:center; color:#999;">Belum ada data presensi</td></tr>
                                <?php endif; ?>
                                <?php while ($row = mysqli_fetch_assoc($qTerbaru)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($row['nim']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_kegiatan']) ?></td>
                                    <td><?= formatTanggal($row['tanggal']) ?></td>
                                    <td><?= substr($row['jam_presensi'], 0, 5) ?></td>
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
