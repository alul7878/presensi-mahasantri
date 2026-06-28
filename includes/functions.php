<?php
/**
 * File fungsi-fungsi bantu (helper functions)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

// Membersihkan input dari karakter berbahaya (basic sanitasi)
function clean($data)
{
    global $koneksi;
    $data = trim($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    $data = mysqli_real_escape_string($koneksi, $data);
    return $data;
}

// Cek apakah user sudah login
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Cek apakah role yang login sesuai
function isRole($role)
{
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Redirect helper
function redirect($url)
{
    header("Location: $url");
    exit;
}

// Wajib login, kalau belum -> tendang ke halaman login
function requireLogin($role = null)
{
    if (!isLoggedIn()) {
        redirect('/presensi-mahasantri/auth/login.php');
    }
    if ($role !== null && !isRole($role)) {
        redirect('/presensi-mahasantri/auth/login.php');
    }
}

// Format tanggal Indonesia, contoh: 28 Juni 2026
function formatTanggal($tanggal)
{
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $pecah = explode('-', $tanggal);
    $tgl = (int) $pecah[2];
    $bln = (int) $pecah[1];
    $thn = $pecah[0];
    return $tgl . ' ' . $bulan[$bln] . ' ' . $thn;
}

// Badge warna status presensi (untuk tampilan)
function badgeStatus($status)
{
    $map = [
        'hadir' => 'badge-hadir',
        'izin'  => 'badge-izin',
        'sakit' => 'badge-sakit',
        'alpha' => 'badge-alpha',
    ];
    $class = $map[$status] ?? 'badge-alpha';
    return '<span class="badge ' . $class . '">' . ucfirst($status) . '</span>';
}

// Flash message sederhana via session
function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
