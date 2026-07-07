<?php
require 'config.php';
require 'includes/functions.php';

$error = '';
$sukses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $nim      = trim($_POST['nim'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || $email === '' || $password === '') {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        // Cek email sudah dipakai atau belum
        $cek = $koneksi->prepare('SELECT id_user FROM users WHERE email = ?');
        $cek->bind_param('s', $email);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = 'Email sudah terdaftar. Silakan masuk.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare(
                'INSERT INTO users (nama, nim, email, password, role) VALUES (?, ?, ?, ?, "mahasiswa")'
            );
            $stmt->bind_param('ssss', $nama, $nim, $email, $hash);
            if ($stmt->execute()) {
                $sukses = true;
            } else {
                $error = 'Pendaftaran gagal, silakan coba lagi.';
            }
            $stmt->close();
        }
        $cek->close();
    }
}

$judul_halaman = 'Daftar Akun';
require 'includes/header.php';
?>

<h1 class="page-title">Daftar Akun Mahasiswa</h1>
<p class="page-subtitle">Buat akun untuk bisa mendaftar ke event kampus.</p>

<?php if ($error): ?><div class="notif notif-error"><?= h($error) ?></div><?php endif; ?>
<?php if ($sukses): ?>
    <div class="notif notif-sukses">Akun berhasil dibuat! Silakan <a href="login.php">masuk di sini</a>.</div>
<?php else: ?>

<div class="form-box">
    <form method="post" action="register.php">
        <label for="nama">Nama Lengkap</label>
        <input type="text" id="nama" name="nama" required>

        <label for="nim">NIM (opsional)</label>
        <input type="text" id="nim" name="nim">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="6" required>

        <button type="submit" class="btn" style="margin-top:18px; width:100%;">Daftar</button>
    </form>
    <p style="margin-top:14px; font-size:0.88rem;">Sudah punya akun? <a href="login.php">Masuk di sini</a>.</p>
</div>

<?php endif; ?>

<?php require 'includes/footer.php'; ?>
