<?php
require '../config.php';
require '../includes/functions.php';

require_role('panitia');
$di_admin = true;

$stmt = $koneksi->prepare(
    "SELECT e.*,
        (SELECT COUNT(*) FROM pendaftaran p WHERE p.id_event = e.id_event AND p.status IN ('terdaftar','hadir')) AS jumlah_peserta
     FROM events e
     WHERE e.id_organisasi = ?
     ORDER BY e.tanggal_mulai DESC"
);
$stmt->bind_param('i', $_SESSION['id_organisasi']);
$stmt->execute();
$daftar_event = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$judul_halaman = 'Kelola Event';
require '../includes/header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
        <h1 class="page-title">Kelola Event</h1>
        <p class="page-subtitle">Event yang diselenggarakan oleh organisasi kamu.</p>
    </div>
    <a href="event_form.php" class="btn btn-aksen">+ Buat Event Baru</a>
</div>

<?php if (($_GET['pesan'] ?? '') === 'tersimpan'): ?>
    <div class="notif notif-sukses">Event berhasil disimpan.</div>
<?php elseif (($_GET['pesan'] ?? '') === 'terhapus'): ?>
    <div class="notif notif-sukses">Event berhasil dihapus.</div>
<?php endif; ?>

<?php if (empty($daftar_event)): ?>
    <div class="kotak-kosong">Belum ada event. Klik "Buat Event Baru" untuk mulai.</div>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>Judul</th>
            <th>Kategori</th>
            <th>Tanggal Mulai</th>
            <th>Peserta</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($daftar_event as $ev): ?>
        <tr>
            <td><?= h($ev['judul']) ?></td>
            <td><?= h($ev['kategori']) ?></td>
            <td><?= format_tanggal($ev['tanggal_mulai']) ?></td>
            <td><a href="peserta.php?id=<?= (int)$ev['id_event'] ?>"><?= (int)$ev['jumlah_peserta'] ?> / <?= (int)$ev['kuota'] ?></a></td>
            <td><span class="status <?= $ev['status'] === 'published' ? 'status-terdaftar' : 'status-waiting' ?>"><?= h(ucfirst($ev['status'])) ?></span></td>
            <td style="display:flex; gap:6px;">
                <a class="btn btn-kecil btn-outline" href="event_form.php?id=<?= (int)$ev['id_event'] ?>">Edit</a>
                <form method="post" action="event_delete.php" data-confirm="Hapus event '<?= h($ev['judul']) ?>'? Semua data pendaftaran ikut terhapus.">
                    <input type="hidden" name="id_event" value="<?= (int)$ev['id_event'] ?>">
                    <button type="submit" class="btn btn-kecil btn-bahaya">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php require '../includes/footer.php'; ?>
