<?php
require '../config.php';
require '../includes/functions.php';

require_role('panitia');
$di_admin = true;

$id_event = (int) ($_GET['id'] ?? 0);

// Pastikan event ini milik organisasi panitia yang login
$stmt = $koneksi->prepare('SELECT * FROM events WHERE id_event = ? AND id_organisasi = ?');
$stmt->bind_param('ii', $id_event, $_SESSION['id_organisasi']);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    header('Location: index.php');
    exit;
}

// Tandai hadir (update sederhana, bagian dari CRUD Update pada pendaftaran)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pendaftaran'])) {
    $id_pendaftaran = (int) $_POST['id_pendaftaran'];
    $stmt = $koneksi->prepare(
        "UPDATE pendaftaran SET status = 'hadir'
         WHERE id_pendaftaran = ? AND id_event = ? AND status = 'terdaftar'"
    );
    $stmt->bind_param('ii', $id_pendaftaran, $id_event);
    $stmt->execute();
    $stmt->close();
    header('Location: peserta.php?id=' . $id_event);
    exit;
}

$stmt = $koneksi->prepare(
    "SELECT p.id_pendaftaran, p.status, p.waktu_daftar, u.nama, u.nim, u.email
     FROM pendaftaran p
     JOIN users u ON u.id_user = p.id_user
     WHERE p.id_event = ?
     ORDER BY FIELD(p.status,'terdaftar','waiting','hadir','batal'), p.waktu_daftar ASC"
);
$stmt->bind_param('i', $id_event);
$stmt->execute();
$peserta = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$judul_halaman = 'Peserta - ' . $event['judul'];
require '../includes/header.php';
?>

<h1 class="page-title">Peserta: <?= h($event['judul']) ?></h1>
<p class="page-subtitle">Total terdaftar: <?= count(array_filter($peserta, fn($p) => in_array($p['status'], ['terdaftar','hadir']))) ?> / <?= (int)$event['kuota'] ?></p>

<?php if (empty($peserta)): ?>
    <div class="kotak-kosong">Belum ada yang mendaftar.</div>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>Nama</th>
            <th>NIM</th>
            <th>Email</th>
            <th>Waktu Daftar</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($peserta as $p): ?>
        <tr>
            <td><?= h($p['nama']) ?></td>
            <td><?= h($p['nim'] ?: '-') ?></td>
            <td><?= h($p['email']) ?></td>
            <td><?= format_tanggal($p['waktu_daftar']) ?></td>
            <td><span class="status status-<?= h($p['status']) ?>"><?= h(ucfirst($p['status'])) ?></span></td>
            <td>
                <?php if ($p['status'] === 'terdaftar'): ?>
                <form method="post">
                    <input type="hidden" name="id_pendaftaran" value="<?= (int)$p['id_pendaftaran'] ?>">
                    <button type="submit" class="btn btn-kecil">Tandai Hadir</button>
                </form>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<p style="margin-top:16px;"><a href="index.php" class="btn btn-outline">&larr; Kembali ke Kelola Event</a></p>

<?php require '../includes/footer.php'; ?>
