<?php
// Komponen ini di-include di setiap halaman admin
// Variabel $activeMenu harus didefinisikan di file pemanggil
$activeMenu = $activeMenu ?? '';
?>
<div class="overlay-bg" id="overlayBg"></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="icon-circle">🕌</div>
        <div>
            <b>Presensi Mahasantri</b>
            <span>Panel Pengurus</span>
        </div>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>"><span class="ico">📊</span> Dashboard</a></li>

        <div class="menu-label">Manajemen Data</div>
        <li><a href="mahasantri.php" class="<?= $activeMenu === 'mahasantri' ? 'active' : '' ?>"><span class="ico">👥</span> Data Mahasantri</a></li>
        <li><a href="kelompok.php" class="<?= $activeMenu === 'kelompok' ? 'active' : '' ?>"><span class="ico">🏷️</span> Kelompok</a></li>
        <li><a href="kegiatan.php" class="<?= $activeMenu === 'kegiatan' ? 'active' : '' ?>"><span class="ico">🗓️</span> Kegiatan</a></li>

        <div class="menu-label">Presensi</div>
        <li><a href="presensi.php" class="<?= $activeMenu === 'presensi' ? 'active' : '' ?>"><span class="ico">✅</span> Input Presensi</a></li>
        <li><a href="rekap.php" class="<?= $activeMenu === 'rekap' ? 'active' : '' ?>"><span class="ico">📋</span> Rekap & Laporan</a></li>

        <div class="menu-label">Lainnya</div>
        <li><a href="profil.php" class="<?= $activeMenu === 'profil' ? 'active' : '' ?>"><span class="ico">⚙️</span> Profil Saya</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../auth/logout.php" class="btn btn-danger btn-block btn-sm">🚪 Keluar</a>
    </div>
</aside>
