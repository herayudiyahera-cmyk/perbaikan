<?php
require 'config.php';
require 'includes/functions.php';

// Jika ada klik kategori (?kategori=Workshop), catat ke cookie preferensi
$kategori_dipilih = $_GET['kategori'] ?? null;
if ($kategori_dipilih && in_array($kategori_dipilih, DAFTAR_KATEGORI, true)) {
    catat_klik_kategori($kategori_dipilih);
}

$favorit = kategori_favorit();

// --- Ambil event dari database ---
if ($kategori_dipilih && in_array($kategori_dipilih, DAFTAR_KATEGORI, true)) {
    // Mahasiswa sedang memfilter manual -> tampilkan sesuai filter itu
    $stmt = $koneksi->prepare(
        "SELECT e.*, o.nama_organisasi FROM events e
         JOIN organisasi o ON o.id_organisasi = e.id_organisasi
         WHERE e.status = 'published' AND e.kategori = ?
         ORDER BY e.tanggal_mulai ASC"
    );
    $stmt->bind_param('s', $kategori_dipilih);
    $stmt->execute();
    $semua_event = $stmt->get_result();
    $stmt->close();
} else {
    $stmt = $koneksi->prepare(
        "SELECT e.*, o.nama_organisasi FROM events e
         JOIN organisasi o ON o.id_organisasi = e.id_organisasi
         WHERE e.status = 'published'
         ORDER BY e.tanggal_mulai ASC"
    );
    $stmt->execute();
    $semua_event = $stmt->get_result();
    $stmt->close();
}

$daftar_event = $semua_event->fetch_all(MYSQLI_ASSOC);

// Jika ada kategori favorit dan user tidak sedang memfilter manual,
// urutkan supaya event dari kategori favorit muncul lebih dulu.
if ($favorit && !$kategori_dipilih) {
    usort($daftar_event, function ($a, $b) use ($favorit) {
        $a_cocok = $a['kategori'] === $favorit ? 0 : 1;
        $b_cocok = $b['kategori'] === $favorit ? 0 : 1;
        return $a_cocok <=> $b_cocok;
    });
}

$judul_halaman = 'Beranda';
require 'includes/header.php';
?>

<h1 class="page-title">Agenda Event Kampus</h1>
<p class="page-subtitle">Semua seminar, workshop, dan festival dari SEMA &amp; Himpunan, terkumpul di satu tempat.</p>

<?php if ($favorit && !$kategori_dipilih): ?>
<div class="rekomendasi-banner">
    ⭐ Berdasarkan kebiasaanmu, kami mengutamakan event kategori <strong><?= h($favorit) ?></strong> di daftar bawah ini.
</div>
<?php endif; ?>

<div class="filter-kategori">
    <a href="index.php" class="<?= !$kategori_dipilih ? 'aktif' : '' ?>">Semua</a>
    <?php foreach (DAFTAR_KATEGORI as $kat): ?>
        <a href="index.php?kategori=<?= urlencode($kat) ?>"
           data-kategori="<?= h($kat) ?>"
           class="<?= $kategori_dipilih === $kat ? 'aktif' : '' ?>"><?= h($kat) ?></a>
    <?php endforeach; ?>
</div>

<?php if (empty($daftar_event)): ?>
    <div class="kotak-kosong">Belum ada event untuk kategori ini.</div>
<?php else: ?>
<div class="grid-event">
    <?php foreach ($daftar_event as $ev): ?>
    <div class="kartu-event">
        <span class="tag-kategori"><?= h($ev['kategori']) ?></span>
        <h3><?= h($ev['judul']) ?></h3>
        <p class="meta-event">📅 <?= format_tanggal($ev['tanggal_mulai']) ?></p>
        <p class="meta-event">📍 <?= h($ev['lokasi']) ?></p>
        <p class="meta-event">🏛️ <?= h($ev['nama_organisasi']) ?></p>
        <a class="btn btn-kecil" href="event_detail.php?id=<?= (int)$ev['id_event'] ?>">Lihat Detail</a>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
