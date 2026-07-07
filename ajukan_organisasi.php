<?php
require 'config.php';
require 'includes/functions.php';

$error = '';
$sukses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_organisasi = trim($_POST['nama_organisasi'] ?? '');
    $deskripsi        = trim($_POST['deskripsi'] ?? '');
    $nama_pj          = trim($_POST['nama_pj'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';

    if ($nama_organisasi === '' || $nama_pj === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        // Cek email penanggung jawab belum dipakai
        $cek = $koneksi->prepare('SELECT id_user FROM users WHERE email = ?');
        $cek->bind_param('s', $email);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = 'Email ini sudah terdaftar. Gunakan email lain atau hubungi Super Admin.';
        } else {
            $koneksi->begin_transaction();

            // 1. Buat organisasi baru dengan status 'pending'
            $stmt = $koneksi->prepare(
                "INSERT INTO organisasi (nama_organisasi, deskripsi, status) VALUES (?, ?, 'pending')"
            );
            $stmt->bind_param('ss', $nama_organisasi, $deskripsi);
            $stmt->execute();
            $id_organisasi_baru = $koneksi->insert_id;
            $stmt->close();

            // 2. Buat akun panitia untuk penanggung jawab organisasi ini
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare(
                "INSERT INTO users (nama, email, password, role, id_organisasi) VALUES (?, ?, ?, 'panitia', ?)"
            );
            $stmt->bind_param('sssi', $nama_pj, $email, $hash, $id_organisasi_baru);

            if ($stmt->execute()) {
                $koneksi->commit();
                $sukses = true;
            } else {
                $koneksi->rollback();
                $error = 'Pengajuan gagal disimpan. Silakan coba lagi.';
            }
            $stmt->close();
        }
        $cek->close();
    }
}

$judul_halaman = 'Ajukan Organisasi';
require 'includes/header.php';
?>

<h1 class="page-title">Ajukan Organisasi Baru</h1>
<p class="page-subtitle">Untuk Himpunan/SEMA yang belum terdaftar dan ingin membuat serta mengelola event sendiri.</p>

<?php if ($error): ?><div class="notif notif-error"><?= h($error) ?></div><?php endif; ?>

<?php if ($sukses): ?>
    <div class="notif notif-sukses">
        Pengajuan berhasil dikirim! Organisasi kamu berstatus <strong>menunggu persetujuan</strong> Super Admin.
        Kamu akan bisa login dan membuat event setelah pengajuan disetujui.
    </div>
    <a class="btn btn-outline" href="index.php">Kembali ke Beranda</a>
<?php else: ?>

<div class="form-box lebar">
    <form method="post">
        <label for="nama_organisasi">Nama Organisasi (Himpunan/SEMA)</label>
        <input type="text" id="nama_organisasi" name="nama_organisasi"
               value="<?= h($_POST['nama_organisasi'] ?? '') ?>" required>

        <label for="deskripsi">Deskripsi Singkat Organisasi</label>
        <textarea id="deskripsi" name="deskripsi"><?= h($_POST['deskripsi'] ?? '') ?></textarea>

        <hr style="border:none; border-top:1px solid var(--garis); margin:20px 0;">
        <p style="font-size:0.88rem; color:var(--tinta-lembut); margin-bottom:0;">
            Akun di bawah ini akan menjadi akun panitia/penanggung jawab untuk mengelola event organisasi ini.
        </p>

        <label for="nama_pj">Nama Penanggung Jawab</label>
        <input type="text" id="nama_pj" name="nama_pj" value="<?= h($_POST['nama_pj'] ?? '') ?>" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= h($_POST['email'] ?? '') ?>" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="6" required>

        <button type="submit" class="btn btn-aksen" style="margin-top:18px;">Kirim Pengajuan</button>
    </form>
</div>

<?php endif; ?>

<?php require 'includes/footer.php'; ?>
