<?php
require 'config.php';
require 'includes/functions.php';

require_role('mahasiswa');

$stmt = $koneksi->prepare(
    "SELECT p.id_pendaftaran, p.status, p.waktu_daftar,
            e.id_event, e.judul, e.kategori, e.lokasi, e.tanggal_mulai
     FROM pendaftaran p
     JOIN events e ON e.id_event = p.id_event
     WHERE p.id_user = ?
     ORDER BY e.tanggal_mulai ASC"
);
$stmt->bind_param('i', $_SESSION['id_user']);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$judul_halaman = 'Event Saya';
require 'includes/header.php';
?>

<h1 class="page-title">Event Saya</h1>
<p class="page-subtitle">Riwayat pendaftaran event kamu.</p>

<?php if (($_GET['pesan'] ?? '') === 'daftar_sukses'): ?>
    <div class="notif notif-sukses">Pendaftaran berhasil dicatat!</div>
<?php elseif (($_GET['pesan'] ?? '') === 'batal_sukses'): ?>
    <div class="notif notif-sukses">Pendaftaran berhasil dibatalkan.</div>
<?php endif; ?>

<?php if (empty($daftar)): ?>
    <div class="kotak-kosong">Kamu belum mendaftar ke event apapun. <a href="index.php">Cari event sekarang</a>.</div>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>Event</th>
            <th>Kategori</th>
            <th>Tanggal</th>
            <th>Lokasi</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($daftar as $d): ?>
        <tr>
            <td><a href="event_detail.php?id=<?= (int)$d['id_event'] ?>"><?= h($d['judul']) ?></a></td>
            <td><?= h($d['kategori']) ?></td>
            <td><?= format_tanggal($d['tanggal_mulai']) ?></td>
            <td><?= h($d['lokasi']) ?></td>
            <td><span class="status status-<?= h($d['status']) ?>"><?= h(ucfirst($d['status'])) ?></span></td>
            <td>
                <?php if ($d['status'] !== 'batal' && $d['status'] !== 'hadir'): ?>
                <form method="post" action="batal_daftar.php" data-confirm="Batalkan pendaftaran ke '<?= h($d['judul']) ?>'?">
                    <input type="hidden" name="id_pendaftaran" value="<?= (int)$d['id_pendaftaran'] ?>">
                    <button type="submit" class="btn btn-kecil btn-bahaya">Batalkan</button>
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

<?php require 'includes/footer.php'; ?>
