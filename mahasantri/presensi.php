<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin('mahasantri');

$pageTitle = 'Presensi Hari Ini';
$pageSubtitle = 'Lakukan presensi kehadiran kegiatan';
$activeMenu = 'presensi';

$mahasantriId = $_SESSION['mahasantri_id'];
$today = date('Y-m-d');
$jamSekarang = date('H:i:s');

// Proses presensi mandiri (status otomatis "hadir" begitu mahasantri menekan tombol)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kegiatan_id'])) {
    $kegiatanId = (int) $_POST['kegiatan_id'];

    // cek dulu apakah sudah presensi
    $stmtCek = mysqli_prepare($koneksi, "SELECT id FROM presensi WHERE mahasantri_id=? AND kegiatan_id=? AND tanggal=?");
    mysqli_stmt_bind_param($stmtCek, 'iis', $mahasantriId, $kegiatanId, $today);
    mysqli_stmt_execute($stmtCek);
    $resCek = mysqli_stmt_get_result($stmtCek);

    if (mysqli_num_rows($resCek) > 0) {
        setFlash('error', 'Anda sudah melakukan presensi untuk kegiatan ini hari ini.');
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO presensi (mahasantri_id, kegiatan_id, tanggal, jam_presensi, status) VALUES (?, ?, ?, ?, 'hadir')");
        mysqli_stmt_bind_param($stmt, 'iiss', $mahasantriId, $kegiatanId, $today, $jamSekarang);
        mysqli_stmt_execute($stmt);
        setFlash('success', 'Presensi berhasil dicatat pukul ' . substr($jamSekarang,0,5) . ' WIB. Terima kasih!');
    }
    redirect('presensi.php');
}

// Proses ajukan izin/sakit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_izin'])) {
    $kegiatanId = (int) $_POST['kegiatan_id_izin'];
    $statusIzin = clean($_POST['status_izin']);
    $keterangan = clean($_POST['keterangan_izin']);

    $stmtCek = mysqli_prepare($koneksi, "SELECT id FROM presensi WHERE mahasantri_id=? AND kegiatan_id=? AND tanggal=?");
    mysqli_stmt_bind_param($stmtCek, 'iis', $mahasantriId, $kegiatanId, $today);
    mysqli_stmt_execute($stmtCek);
    $resCek = mysqli_stmt_get_result($stmtCek);

    if (mysqli_num_rows($resCek) > 0) {
        setFlash('error', 'Anda sudah memiliki catatan presensi untuk kegiatan ini hari ini.');
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO presensi (mahasantri_id, kegiatan_id, tanggal, jam_presensi, status, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iissss', $mahasantriId, $kegiatanId, $today, $jamSekarang, $statusIzin, $keterangan);
        mysqli_stmt_execute($stmt);
        setFlash('success', 'Pengajuan ' . ucfirst($statusIzin) . ' berhasil dikirim.');
    }
    redirect('presensi.php');
}

// Ambil kegiatan aktif hari ini
$qKegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan WHERE status='aktif' ORDER BY jam_mulai ASC");
$kegiatanList = [];
while ($k = mysqli_fetch_assoc($qKegiatan)) {
    $stmt = mysqli_prepare($koneksi, "SELECT status, jam_presensi, keterangan FROM presensi WHERE mahasantri_id=? AND kegiatan_id=? AND tanggal=?");
    mysqli_stmt_bind_param($stmt, 'iis', $mahasantriId, $k['id'], $today);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $existing = mysqli_fetch_assoc($res);
    $k['presensi'] = $existing;
    $kegiatanList[] = $k;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi Hari Ini - Mahasantri</title>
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

            <div class="card" style="background:linear-gradient(135deg,var(--hijau-tua),var(--hijau)); color:#fff;">
                <div class="card-body" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                    <div>
                        <div style="font-size:13px; opacity:.8;">Hari ini</div>
                        <div style="font-size:18px; font-weight:700;"><?= formatTanggal($today) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:13px; opacity:.8;">Jam sekarang</div>
                        <div style="font-size:18px; font-weight:700;" id="jamLive"><?= date('H:i:s') ?> WIB</div>
                    </div>
                </div>
            </div>

            <?php if (empty($kegiatanList)): ?>
                <div class="card"><div class="card-body">
                    <div class="empty-state">
                        <div class="ico">🗓️</div>
                        <p>Belum ada kegiatan aktif yang dijadwalkan oleh pengurus.</p>
                    </div>
                </div></div>
            <?php endif; ?>

            <?php foreach ($kegiatanList as $k): ?>
            <div class="card">
                <div class="card-header">
                    <h3><?= htmlspecialchars($k['nama_kegiatan']) ?></h3>
                    <span class="text-muted"><?= substr($k['jam_mulai'],0,5) ?> - <?= substr($k['jam_selesai'],0,5) ?> WIB</span>
                </div>
                <div class="card-body">
                    <?php if ($k['keterangan']): ?><p class="text-muted" style="margin-top:0;"><?= htmlspecialchars($k['keterangan']) ?></p><?php endif; ?>

                    <?php if ($k['presensi']): ?>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <?= badgeStatus($k['presensi']['status']) ?>
                            <span class="text-muted">
                                Tercatat pukul <?= substr($k['presensi']['jam_presensi'],0,5) ?> WIB
                                <?php if ($k['presensi']['keterangan']): ?> — <?= htmlspecialchars($k['presensi']['keterangan']) ?><?php endif; ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <div class="btn-group">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="kegiatan_id" value="<?= $k['id'] ?>">
                                <button type="submit" class="btn btn-primary">✅ Presensi Hadir Sekarang</button>
                            </form>
                            <button type="button" class="btn btn-outline" onclick="document.getElementById('modalIzin<?= $k['id'] ?>').style.display='flex'">📄 Ajukan Izin/Sakit</button>
                        </div>

                        <div id="modalIzin<?= $k['id'] ?>" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:200; align-items:center; justify-content:center; padding:20px;">
                            <div style="background:#fff; border-radius:14px; max-width:420px; width:100%;">
                                <form method="POST">
                                    <input type="hidden" name="aksi_izin" value="1">
                                    <input type="hidden" name="kegiatan_id_izin" value="<?= $k['id'] ?>">
                                    <div class="card-header"><h3>Ajukan Izin/Sakit</h3></div>
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Kegiatan</label>
                                            <input type="text" class="form-control" value="<?= htmlspecialchars($k['nama_kegiatan']) ?>" disabled>
                                        </div>
                                        <div class="form-group">
                                            <label>Status</label>
                                            <select name="status_izin" class="form-control" required>
                                                <option value="izin">Izin</option>
                                                <option value="sakit">Sakit</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Keterangan</label>
                                            <input type="text" name="keterangan_izin" class="form-control" placeholder="contoh: Sakit demam, ada keperluan keluarga, dll" required>
                                        </div>
                                    </div>
                                    <div class="card-header" style="border-top:1px solid #f0f0f0; border-bottom:none;">
                                        <button type="button" class="btn btn-sm" style="background:#f1f1f1;" onclick="document.getElementById('modalIzin<?= $k['id'] ?>').style.display='none'">Batal</button>
                                        <button type="submit" class="btn btn-primary btn-sm">Kirim Pengajuan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

        </div>
    </div>
</div>
<script src="../assets/js/main.js"></script>
<script>
// Jam realtime sederhana
function updateJam() {
    var el = document.getElementById('jamLive');
    if (!el) return;
    var now = new Date();
    var h = String(now.getHours()).padStart(2,'0');
    var m = String(now.getMinutes()).padStart(2,'0');
    var s = String(now.getSeconds()).padStart(2,'0');
    el.textContent = h + ':' + m + ':' + s + ' WIB';
}
setInterval(updateJam, 1000);
</script>
</body>
</html>
