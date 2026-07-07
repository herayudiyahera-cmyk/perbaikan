<?php
/**
 * config.php
 * Koneksi database + inisialisasi session.
 * Wajib di-include di setiap halaman (paling atas, sebelum ada output HTML).
 */

// Mulai session di sini (satu kali, terpusat)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Konfigurasi Database ---
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'agendakampus');

$koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($koneksi->connect_error) {
    die('Koneksi database gagal: ' . $koneksi->connect_error);
}

$koneksi->set_charset('utf8mb4');

// Daftar kategori event yang valid (dipakai di banyak halaman)
define('DAFTAR_KATEGORI', ['Seminar', 'Workshop', 'Festival Seni', 'Lomba', 'Lainnya']);
