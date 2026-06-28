<?php
$activeMenu = $activeMenu ?? '';
?>
<div class="overlay-bg" id="overlayBg"></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="icon-circle">🕌</div>
        <div>
            <b>Presensi Mahasantri</b>
            <span>Panel Mahasantri</span>
        </div>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>"><span class="ico">📊</span> Dashboard</a></li>
        <li><a href="presensi.php" class="<?= $activeMenu === 'presensi' ? 'active' : '' ?>"><span class="ico">✅</span> Presensi Hari Ini</a></li>
        <li><a href="riwayat.php" class="<?= $activeMenu === 'riwayat' ? 'active' : '' ?>"><span class="ico">📋</span> Riwayat Kehadiran</a></li>
        <li><a href="profil.php" class="<?= $activeMenu === 'profil' ? 'active' : '' ?>"><span class="ico">⚙️</span> Profil Saya</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../auth/logout.php" class="btn btn-danger btn-block btn-sm">🚪 Keluar</a>
    </div>
</aside>
