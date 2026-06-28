<?php
/**
 * Script bantu untuk generate password hash yang valid.
 * Cara pakai:
 * 1. Letakkan file ini di folder presensi-mahasantri/ (sejajar dengan folder admin, auth, dll)
 * 2. Buka lewat browser: http://localhost/presensi-mahasantri/generate_hash.php
 * 3. Copy hasil hash yang muncul
 * 4. Jalankan query UPDATE di phpMyAdmin sesuai instruksi yang muncul di halaman
 * 5. SETELAH SELESAI, HAPUS FILE INI dari folder (demi keamanan)
 */

$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Generate Password Hash</h2>";
echo "<p>Password asli: <b>$password</b></p>";
echo "<p>Hash yang dihasilkan:</p>";
echo "<textarea style='width:100%;height:80px;font-family:monospace;'>$hash</textarea>";

echo "<h3>Jalankan query ini di phpMyAdmin (tab SQL):</h3>";
echo "<textarea style='width:100%;height:150px;font-family:monospace;'>";
echo "UPDATE users SET password = '$hash' WHERE username = 'admin';\n";
echo "UPDATE users SET password = '$hash' WHERE username = 'A710230001';\n";
echo "UPDATE users SET password = '$hash' WHERE username = 'A710230002';\n";
echo "UPDATE users SET password = '$hash' WHERE username = 'A710230003';";
echo "</textarea>";

echo "<p>Verifikasi hash cocok: " . (password_verify($password, $hash) ? '<b style="color:green">VALID ✓</b>' : '<b style="color:red">TIDAK VALID ✗</b>') . "</p>";

echo "<hr><p style='color:red;'><b>PENTING:</b> Setelah selesai update password di database, segera hapus file generate_hash.php ini dari folder project untuk alasan keamanan.</p>";
