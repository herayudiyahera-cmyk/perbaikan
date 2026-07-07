<?php
/**
 * functions.php
 * Kumpulan fungsi bantu yang dipakai di banyak halaman.
 */

// ---------- SESSION / AUTENTIKASI ----------

function user_login($id_user, $nama, $role, $id_organisasi = null) {
    // Regenerasi ID session tiap kali login = mencegah session fixation
    session_regenerate_id(true);
    $_SESSION['id_user']       = $id_user;
    $_SESSION['nama']          = $nama;
    $_SESSION['role']          = $role;
    $_SESSION['id_organisasi'] = $id_organisasi;
}

function is_logged_in() {
    return isset($_SESSION['id_user']);
}

function current_role() {
    return $_SESSION['role'] ?? null;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_role($role) {
    require_login();
    if (current_role() !== $role) {
        header('Location: index.php');
        exit;
    }
}

function user_logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie('PHPSESSID', '', time() - 42000, $params['path'], $params['domain']);
    }
    session_destroy();
}

// ---------- COOKIE PREFERENSI KATEGORI ----------
// Cookie ini TIDAK berisi data pribadi, hanya menyimpan kategori
// yang paling sering dibuka mahasiswa, untuk personalisasi tampilan.

define('COOKIE_KATEGORI', 'agendakampus_kategori');
define('COOKIE_UMUR', 60 * 60 * 24 * 30); // 30 hari

function catat_klik_kategori($kategori) {
    if (!in_array($kategori, DAFTAR_KATEGORI, true)) {
        return;
    }
    // Ambil data klik yang sudah ada (format: "Workshop:5|Seminar:2")
    $data = [];
    if (isset($_COOKIE[COOKIE_KATEGORI])) {
        foreach (explode('|', $_COOKIE[COOKIE_KATEGORI]) as $pair) {
            [$k, $v] = array_pad(explode(':', $pair), 2, 0);
            if ($k !== '') {
                $data[$k] = (int) $v;
            }
        }
    }
    $data[$kategori] = ($data[$kategori] ?? 0) + 1;

    // Susun ulang jadi string cookie
    $parts = [];
    foreach ($data as $k => $v) {
        $parts[] = $k . ':' . $v;
    }
    setcookie(COOKIE_KATEGORI, implode('|', $parts), time() + COOKIE_UMUR, '/');
}

function kategori_favorit() {
    if (!isset($_COOKIE[COOKIE_KATEGORI])) {
        return null;
    }
    $data = [];
    foreach (explode('|', $_COOKIE[COOKIE_KATEGORI]) as $pair) {
        [$k, $v] = array_pad(explode(':', $pair), 2, 0);
        if ($k !== '') {
            $data[$k] = (int) $v;
        }
    }
    if (empty($data)) {
        return null;
    }
    arsort($data); // urutkan dari klik terbanyak
    return array_key_first($data);
}

// ---------- LAIN-LAIN ----------

function h($string) {
    // Escape output supaya aman dari XSS
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function format_tanggal($datetime) {
    $bulan = [
        1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',
        7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'
    ];
    $ts = strtotime($datetime);
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y H:i', $ts);
}
