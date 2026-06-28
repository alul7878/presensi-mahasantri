<?php
require_once __DIR__ . '/../includes/functions.php';

$_SESSION = [];
session_destroy();

session_start();
setFlash('success', 'Anda telah berhasil logout.');
redirect('/presensi-mahasantri/auth/login.php');
