<?php
require 'config.php';
require 'includes/functions.php';

require_role('mahasiswa');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id_event = (int) ($_POST['id_event'] ?? 0);
$id_user  = (int) $_SESSION['id_user'];

// Ambil data event dan kunci baris untuk hitung kuota secara aman
$koneksi->begin_transaction();

$stmt = $koneksi->prepare(
    "SELECT kuota, tanggal_tutup_daftar FROM events WHERE id_event = ? AND status = 'published' FOR UPDATE"
);
$stmt->bind_param('i', $id_event);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    $koneksi->rollback();
    header('Location: index.php');
    exit;
}

if (strtotime($event['tanggal_tutup_daftar']) < time()) {
    $koneksi->rollback();
    header('Location: event_detail.php?id=' . $id_event . '&pesan=tutup');
    exit;
}

// Cek sudah pernah daftar (dan belum batal)
$stmt = $koneksi->prepare(
    "SELECT id_pendaftaran FROM pendaftaran WHERE id_user = ? AND id_event = ? AND status != 'batal'"
);
$stmt->bind_param('ii', $id_user, $id_event);
$stmt->execute();
$sudah = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($sudah) {
    $koneksi->rollback();
    header('Location: event_detail.php?id=' . $id_event);
    exit;
}

// Hitung peserta aktif untuk menentukan status: terdaftar vs waiting
$stmt = $koneksi->prepare(
    "SELECT COUNT(*) AS jumlah FROM pendaftaran WHERE id_event = ? AND status IN ('terdaftar','hadir')"
);
$stmt->bind_param('i', $id_event);
$stmt->execute();
$jumlah = $stmt->get_result()->fetch_assoc()['jumlah'];
$stmt->close();

$status = ($jumlah < $event['kuota']) ? 'terdaftar' : 'waiting';

$stmt = $koneksi->prepare(
    'INSERT INTO pendaftaran (id_user, id_event, status) VALUES (?, ?, ?)'
);
$stmt->bind_param('iis', $id_user, $id_event, $status);
$stmt->execute();
$stmt->close();

$koneksi->commit();

header('Location: dashboard.php?pesan=daftar_sukses');
exit;
