<?php
/**
 * File Koneksi Database
 * Sistem Informasi Presensi Mahasantri Berbasis Web
 *
 * Sesuaikan DB_USER & DB_PASS jika konfigurasi MySQL XAMPP kamu berbeda.
 * Default XAMPP: user = root, password = "" (kosong)
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'presensi_mahasantri');

// Koneksi menggunakan MySQLi
$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$koneksi) {
    die('<div style="font-family:sans-serif;padding:30px;color:#b91c1c;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;margin:30px;">
        <h2>Koneksi Database Gagal</h2>
        <p>' . mysqli_connect_error() . '</p>
        <p>Pastikan:</p>
        <ul>
            <li>Service <b>MySQL</b> di XAMPP Control Panel sudah <b>Start</b></li>
            <li>Database <b>presensi_mahasantri</b> sudah diimport lewat phpMyAdmin</li>
            <li>Konfigurasi di <code>config/koneksi.php</code> sudah sesuai</li>
        </ul>
    </div>');
}

mysqli_set_charset($koneksi, 'utf8mb4');

// Set timezone PHP (samakan dengan WIB)
date_default_timezone_set('Asia/Jakarta');
