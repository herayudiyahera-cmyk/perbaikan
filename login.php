<?php
require 'config.php';
require 'includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $koneksi->prepare(
            'SELECT u.id_user, u.nama, u.password, u.role, u.id_organisasi, o.status AS status_organisasi
             FROM users u
             LEFT JOIN organisasi o ON o.id_organisasi = u.id_organisasi
             WHERE u.email = ?'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $hasil = $stmt->get_result();
        $user = $hasil->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            // Kalau akun ini panitia, cek dulu status organisasinya
            if ($user['role'] === 'panitia' && $user['status_organisasi'] !== 'disetujui') {
                if ($user['status_organisasi'] === 'pending') {
                    $error = 'Pengajuan organisasi kamu masih menunggu persetujuan Super Admin.';
                } else {
                    $error = 'Pengajuan organisasi kamu ditolak. Hubungi Super Admin untuk informasi lebih lanjut.';
                }
            } else {
                user_login($user['id_user'], $user['nama'], $user['role'], $user['id_organisasi']);
                if ($user['role'] === 'panitia') {
                    header('Location: admin/index.php');
                } elseif ($user['role'] === 'superadmin') {
                    header('Location: admin/persetujuan.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }
        } else {
            $error = 'Email atau password salah.';
        }
    }
}

$judul_halaman = 'Masuk';
require 'includes/header.php';
?>

<h1 class="page-title">Masuk ke AgendaKampus</h1>
<p class="page-subtitle">Gunakan akun mahasiswa atau akun panitia organisasi.</p>

<?php if ($error): ?><div class="notif notif-error"><?= h($error) ?></div><?php endif; ?>

<div class="form-box">
    <form method="post" action="login.php">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit" class="btn" style="margin-top:18px; width:100%;">Masuk</button>
    </form>
    <p style="margin-top:14px; font-size:0.88rem;">Belum punya akun? <a href="register.php">Daftar di sini</a>.</p>
    <p style="margin-top:6px; font-size:0.88rem;">Perwakilan Himpunan/SEMA baru? <a href="ajukan_organisasi.php">Ajukan organisasi di sini</a>.</p>
</div>

<?php require 'includes/footer.php'; ?>
