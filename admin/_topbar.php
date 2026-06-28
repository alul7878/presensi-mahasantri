<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$namaAdmin = $_SESSION['nama_lengkap'] ?? 'Admin';
$inisial = mb_strtoupper(mb_substr($namaAdmin, 0, 1));
?>
<div class="topbar">
    <div style="display:flex; align-items:center; gap:14px;">
        <button class="burger" onclick="toggleSidebar()">☰</button>
        <div>
            <h2><?= htmlspecialchars($pageTitle) ?></h2>
            <?php if ($pageSubtitle): ?><div class="subtitle"><?= htmlspecialchars($pageSubtitle) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="topbar-user">
        <div>
            <div class="nama"><?= htmlspecialchars($namaAdmin) ?></div>
            <div class="peran">Pengurus Pesantren</div>
        </div>
        <div class="user-avatar"><?= htmlspecialchars($inisial) ?></div>
    </div>
</div>
