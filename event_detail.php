<?php
require 'config.php';
require 'includes/functions.php';

$id_event = (int) ($_GET['id'] ?? 0);

$stmt = $koneksi->prepare(
    "SELECT e.*, o.nama_organisasi FROM events e
     JOIN organisasi o ON o.id_organisasi = e.id_organisasi
     WHERE e.id_event = ? AND e.status = 'published'"
);
$stmt->bind_param('i', $id_event);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    http_response_code(404);
    $judul_halaman = 'Event tidak ditemukan';
    require 'includes/header.php';
    echo '<div class="kotak-kosong">Event tidak ditemukan atau belum dipublikasikan.</div>';
    require 'includes/footer.php';
    exit;
}

// Hitung jumlah peserta yang statusnya aktif (terdaftar/hadir)
$stmt = $koneksi->prepare(
    "SELECT COUNT(*) AS jumlah FROM pendaftaran WHERE id_event = ? AND status IN ('terdaftar','hadir')"
);
$stmt->bind_param('i', $id_event);
$stmt->execute();
$jumlah_terdaftar = $stmt->get_result()->fetch_assoc()['jumlah'];
$stmt->close();

$kuota_penuh = $jumlah_terdaftar >= $event['kuota'];
$sudah_daftar = false;

if (is_logged_in() && current_role() === 'mahasiswa') {
    $stmt = $koneksi->prepare(
        "SELECT status FROM pendaftaran WHERE id_user = ? AND id_event = ? AND status != 'batal'"
    );
    $stmt->bind_param('ii', $_SESSION['id_user'], $id_event);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $sudah_daftar = $baris['status'] ?? false;
}

$judul_halaman = $event['judul'];
require 'includes/header.php';
?>

<span class="tag-kategori"><?= h($event['kategori']) ?></span>
<h1 class="page-title"><?= h($event['judul']) ?></h1>
<p class="page-subtitle">Diselenggarakan oleh <?= h($event['nama_organisasi']) ?></p>

<div class="form-box lebar">
    <p class="meta-event">📅 Mulai: <strong><?= format_tanggal($event['tanggal_mulai']) ?></strong></p>
    <p class="meta-event">⏰ Tutup pendaftaran: <strong><?= format_tanggal($event['tanggal_tutup_daftar']) ?></strong></p>
    <p class="meta-event">📍 Lokasi: <strong><?= h($event['lokasi']) ?></strong></p>
    <p class="meta-event">👥 Kuota: <strong><?= (int)$jumlah_terdaftar ?> / <?= (int)$event['kuota'] ?> peserta</strong></p>

    <hr style="border:none; border-top:1px solid var(--garis); margin:18px 0;">
    <p><?= nl2br(h($event['deskripsi'])) ?></p>
    <hr style="border:none; border-top:1px solid var(--garis); margin:18px 0;">

    <?php if (!is_logged_in()): ?>
        <p><a class="btn" href="login.php">Masuk untuk mendaftar</a></p>

    <?php elseif (current_role() !== 'mahasiswa'): ?>
        <p class="notif notif-error">Akun panitia tidak dapat mendaftar sebagai peserta.</p>

    <?php elseif ($sudah_daftar): ?>
        <p class="notif notif-sukses">
            Kamu sudah terdaftar di event ini — status:
            <span class="status status-<?= h($sudah_daftar) ?>"><?= h(ucfirst($sudah_daftar)) ?></span>
        </p>
        <a class="btn btn-outline" href="dashboard.php">Lihat di Event Saya</a>

    <?php elseif (strtotime($event['tanggal_tutup_daftar']) < time()): ?>
        <p class="notif notif-error">Pendaftaran untuk event ini sudah ditutup.</p>

    <?php else: ?>
        <form method="post" action="daftar.php">
            <input type="hidden" name="id_event" value="<?= (int)$event['id_event'] ?>">
            <button type="submit" class="btn btn-aksen">
                <?= $kuota_penuh ? 'Daftar Waiting List' : 'Daftar Sekarang' ?>
            </button>
        </form>
        <?php if ($kuota_penuh): ?>
            <p style="font-size:0.85rem; color:var(--tinta-lembut); margin-top:8px;">Kuota utama sudah penuh, kamu akan masuk daftar tunggu.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
