<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    if (isRole('admin')) {
        redirect('/presensi-mahasantri/admin/dashboard.php');
    } else {
        redirect('/presensi-mahasantri/mahasantri/dashboard.php');
    }
} else {
    redirect('/presensi-mahasantri/auth/login.php');
}
