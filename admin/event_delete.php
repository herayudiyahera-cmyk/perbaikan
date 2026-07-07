<?php
require '../config.php';
require '../includes/functions.php';

require_role('panitia');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id_event = (int) ($_POST['id_event'] ?? 0);

// Pastikan event yang dihapus benar milik organisasi panitia yang login
$stmt = $koneksi->prepare('DELETE FROM events WHERE id_event = ? AND id_organisasi = ?');
$stmt->bind_param('ii', $id_event, $_SESSION['id_organisasi']);
$stmt->execute();
$stmt->close();

header('Location: index.php?pesan=terhapus');
exit;
