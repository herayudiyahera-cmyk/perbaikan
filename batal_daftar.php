<?php
require 'config.php';
require 'includes/functions.php';

require_role('mahasiswa');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$id_pendaftaran = (int) ($_POST['id_pendaftaran'] ?? 0);

// Pastikan pendaftaran ini benar milik mahasiswa yang sedang login
$stmt = $koneksi->prepare(
    "UPDATE pendaftaran SET status = 'batal'
     WHERE id_pendaftaran = ? AND id_user = ?"
);
$stmt->bind_param('ii', $id_pendaftaran, $_SESSION['id_user']);
$stmt->execute();
$stmt->close();

header('Location: dashboard.php?pesan=batal_sukses');
exit;
