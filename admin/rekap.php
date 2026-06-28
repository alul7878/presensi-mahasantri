<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

$pageTitle = 'Rekap & Laporan';
$pageSubtitle = 'Lihat dan ekspor riwayat kehadiran mahasantri';
$activeMenu = 'rekap';

$tglMulai = clean($_GET['tgl_mulai'] ?? date('Y-m-01'));
$tglAkhir = clean($_GET['tgl_akhir'] ?? date('Y-m-d'));
$kegiatanFilter = (int) ($_GET['kegiatan_id'] ?? 0);
$statusFilter = clean($_GET['status'] ?? '');

$where = "WHERE p.tanggal BETWEEN '$tglMulai' AND '$tglAkhir'";
if ($kegiatanFilter > 0) $where .= " AND p.kegiatan_id = $kegiatanFilter";
if ($statusFilter !== '') $where .= " AND p.status = '$statusFilter'";

$query = "
    SELECT p.*, m.nama_lengkap, m.nim, k.nama_kegiatan
    FROM presensi p
    JOIN mahasantri m ON p.mahasantri_id = m.id
    JOIN kegiatan k ON p.kegiatan_id = k.id
    $where
    ORDER BY p.tanggal DESC, p.jam_presensi DESC
";

// ==== EXPORT CSV ====
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $result = mysqli_query($koneksi, $query);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=rekap_presensi_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['NIM', 'Nama', 'Kegiatan', 'Tanggal', 'Jam', 'Status', 'Keterangan']);
    while ($row = mysqli_fetch_assoc($result)) {
        fputcsv($output, [
            $row['nim'], $row['nama_lengkap'], $row['nama_kegiatan'],
            $row['tanggal'], substr($row['jam_presensi'],0,5), ucfirst($row['status']), $row['keterangan']
        ]);
    }
    fclose($output);
    exit;
}

$qResult = mysqli_query($koneksi, $query);
$qKegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan ORDER BY nama_kegiatan ASC");

// Hitung ringkasan
$ringkasanQ = "
    SELECT status, COUNT(*) AS jumlah FROM presensi p $where GROUP BY status
";
$ringkasanResult = mysqli_query($koneksi, $ringkasanQ);
$ringkasan = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alpha'=>0];
while ($r = mysqli_fetch_assoc($ringkasanResult)) {
    $ringkasan[$r['status']] = $r['jumlah'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap & Laporan - Presensi Mahasantri</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
    <?php include '_sidebar.php'; ?>
    <div class="main-content">
        <?php include '_topbar.php'; ?>
        <div class="page-body">

            <div class="card">
                <div class="card-header"><h3>🔍 Filter Rekap</h3></div>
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
                        <div class="form-group">
                            <label>Kegiatan</label>
                            <select name="kegiatan_id" class="form-control">
                                <option value="">Semua Kegiatan</option>
                                <?php while ($k = mysqli_fetch_assoc($qKegiatan)): ?>
                                    <option value="<?= $k['id'] ?>" <?= $kegiatanFilter == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kegiatan']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="">Semua Status</option>
                                <option value="hadir" <?= $statusFilter=='hadir'?'selected':'' ?>>Hadir</option>
                                <option value="izin" <?= $statusFilter=='izin'?'selected':'' ?>>Izin</option>
                                <option value="sakit" <?= $statusFilter=='sakit'?'selected':'' ?>>Sakit</option>
                                <option value="alpha" <?= $statusFilter=='alpha'?'selected':'' ?>>Alpha</option>
                            </select>
                        </div>
                        <div class="form-group full btn-group">
                            <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                            <a href="?tgl_mulai=<?= $tglMulai ?>&tgl_akhir=<?= $tglAkhir ?>&kegiatan_id=<?= $kegiatanFilter ?>&status=<?= $statusFilter ?>&export=csv" class="btn btn-emas">⬇ Ekspor CSV</a>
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
                <div class="card-header"><h3>📋 Hasil Rekap (<?= formatTanggal($tglMulai) ?> - <?= formatTanggal($tglAkhir) ?>)</h3></div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>NIM</th><th>Nama</th><th>Kegiatan</th><th>Tanggal</th><th>Jam</th><th>Status</th><th>Keterangan</th></tr></thead>
                            <tbody>
                                <?php if (mysqli_num_rows($qResult) === 0): ?>
                                    <tr><td colspan="7" style="text-align:center;color:#999;">Tidak ada data sesuai filter</td></tr>
                                <?php endif; ?>
                                <?php while ($row = mysqli_fetch_assoc($qResult)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nim']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_kegiatan']) ?></td>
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
