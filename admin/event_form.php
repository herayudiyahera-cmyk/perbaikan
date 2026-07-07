<?php
require '../config.php';
require '../includes/functions.php';

require_role('panitia');
$di_admin = true;

$id_event = (int) ($_GET['id'] ?? 0);
$mode_edit = $id_event > 0;
$error = '';

// Nilai default form (dipakai saat tambah baru atau kalau ada error validasi)
$form = [
    'judul' => '', 'deskripsi' => '', 'kategori' => 'Seminar', 'lokasi' => '',
    'tanggal_mulai' => '', 'tanggal_tutup_daftar' => '', 'kuota' => 30, 'status' => 'published',
];

if ($mode_edit) {
    $stmt = $koneksi->prepare('SELECT * FROM events WHERE id_event = ? AND id_organisasi = ?');
    $stmt->bind_param('ii', $id_event, $_SESSION['id_organisasi']);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$data) {
        header('Location: index.php');
        exit;
    }
    // Format ulang datetime untuk input type="datetime-local"
    $data['tanggal_mulai'] = date('Y-m-d\TH:i', strtotime($data['tanggal_mulai']));
    $data['tanggal_tutup_daftar'] = date('Y-m-d\TH:i', strtotime($data['tanggal_tutup_daftar']));
    $form = $data;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['judul']   = trim($_POST['judul'] ?? '');
    $form['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $form['kategori'] = $_POST['kategori'] ?? '';
    $form['lokasi']   = trim($_POST['lokasi'] ?? '');
    $form['tanggal_mulai'] = $_POST['tanggal_mulai'] ?? '';
    $form['tanggal_tutup_daftar'] = $_POST['tanggal_tutup_daftar'] ?? '';
    $form['kuota']    = (int) ($_POST['kuota'] ?? 0);
    $form['status']   = $_POST['status'] ?? 'published';

    if ($form['judul'] === '' || $form['lokasi'] === '' || !$form['tanggal_mulai'] || !$form['tanggal_tutup_daftar']) {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!in_array($form['kategori'], DAFTAR_KATEGORI, true)) {
        $error = 'Kategori tidak valid.';
    } elseif ($form['kuota'] < 1) {
        $error = 'Kuota minimal 1 peserta.';
    } elseif (strtotime($form['tanggal_tutup_daftar']) >= strtotime($form['tanggal_mulai'])) {
        $error = 'Tanggal tutup pendaftaran harus sebelum tanggal mulai acara.';
    } else {
        $tgl_mulai = date('Y-m-d H:i:s', strtotime($form['tanggal_mulai']));
        $tgl_tutup = date('Y-m-d H:i:s', strtotime($form['tanggal_tutup_daftar']));

        if ($mode_edit) {
            $stmt = $koneksi->prepare(
                'UPDATE events SET judul=?, deskripsi=?, kategori=?, lokasi=?, tanggal_mulai=?,
                 tanggal_tutup_daftar=?, kuota=?, status=?
                 WHERE id_event=? AND id_organisasi=?'
            );
            $stmt->bind_param(
                'ssssssisii',
                $form['judul'], $form['deskripsi'], $form['kategori'], $form['lokasi'],
                $tgl_mulai, $tgl_tutup, $form['kuota'], $form['status'],
                $id_event, $_SESSION['id_organisasi']
            );
        } else {
            $stmt = $koneksi->prepare(
                'INSERT INTO events (judul, deskripsi, kategori, lokasi, tanggal_mulai,
                 tanggal_tutup_daftar, kuota, id_organisasi, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'ssssssiis',
                $form['judul'], $form['deskripsi'], $form['kategori'], $form['lokasi'],
                $tgl_mulai, $tgl_tutup, $form['kuota'], $_SESSION['id_organisasi'], $form['status']
            );
        }

        if ($stmt->execute()) {
            $stmt->close();
            header('Location: index.php?pesan=tersimpan');
            exit;
        } else {
            $error = 'Gagal menyimpan data. Coba lagi.';
        }
    }
}

$judul_halaman = $mode_edit ? 'Edit Event' : 'Buat Event Baru';
require '../includes/header.php';
?>

<h1 class="page-title"><?= $mode_edit ? 'Edit Event' : 'Buat Event Baru' ?></h1>
<p class="page-subtitle">Lengkapi informasi acara di bawah ini.</p>

<?php if ($error): ?><div class="notif notif-error"><?= h($error) ?></div><?php endif; ?>

<div class="form-box lebar">
    <form method="post" id="form-event">
        <label for="judul">Judul Event</label>
        <input type="text" id="judul" name="judul" value="<?= h($form['judul']) ?>" required>

        <label for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi"><?= h($form['deskripsi']) ?></textarea>

        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori">
            <?php foreach (DAFTAR_KATEGORI as $kat): ?>
                <option value="<?= h($kat) ?>" <?= $form['kategori'] === $kat ? 'selected' : '' ?>><?= h($kat) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="lokasi">Lokasi</label>
        <input type="text" id="lokasi" name="lokasi" value="<?= h($form['lokasi']) ?>" required>

        <label for="tanggal_mulai">Tanggal &amp; Jam Mulai Acara</label>
        <input type="datetime-local" id="tanggal_mulai" name="tanggal_mulai" value="<?= h($form['tanggal_mulai']) ?>" required>

        <label for="tanggal_tutup_daftar">Tanggal &amp; Jam Tutup Pendaftaran</label>
        <input type="datetime-local" id="tanggal_tutup_daftar" name="tanggal_tutup_daftar" value="<?= h($form['tanggal_tutup_daftar']) ?>" required>

        <label for="kuota">Kuota Peserta</label>
        <input type="number" id="kuota" name="kuota" min="1" value="<?= (int)$form['kuota'] ?>" required>

        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="published" <?= $form['status'] === 'published' ? 'selected' : '' ?>>Published (tampil ke mahasiswa)</option>
            <option value="draft" <?= $form['status'] === 'draft' ? 'selected' : '' ?>>Draft (belum tampil)</option>
        </select>

        <div style="display:flex; gap:10px; margin-top:20px;">
            <button type="submit" class="btn btn-aksen"><?= $mode_edit ? 'Simpan Perubahan' : 'Simpan Event' ?></button>
            <a href="index.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php require '../includes/footer.php'; ?>
