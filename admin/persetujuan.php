<?php
require '../config.php';
require '../includes/functions.php';

require_role('superadmin');
$di_admin = true;

// Proses aksi setuju/tolak
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_organisasi = (int) ($_POST['id_organisasi'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if (in_array($aksi, ['setuju', 'tolak'], true)) {
        $status_baru = $aksi === 'setuju' ? 'disetujui' : 'ditolak';
        $stmt = $koneksi->prepare('UPDATE organisasi SET status = ? WHERE id_organisasi = ?');
        $stmt->bind_param('si', $status_baru, $id_organisasi);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: persetujuan.php?pesan=' . ($aksi === 'setuju' ? 'disetujui' : 'ditolak'));
    exit;
}

// Ambil semua organisasi yang masih pending, beserta data penanggung jawabnya
$stmt = $koneksi->prepare(
    "SELECT o.id_organisasi, o.nama_organisasi, o.deskripsi, u.nama AS nama_pj, u.email
     FROM organisasi o
     JOIN users u ON u.id_organisasi = o.id_organisasi AND u.role = 'panitia'
     WHERE o.status = 'pending'
     ORDER BY o.id_organisasi ASC"
);
$stmt->execute();
$daftar_pending = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$judul_halaman = 'Persetujuan Organisasi';
require '../includes/header.php';
?>

<h1 class="page-title">Persetujuan Pengajuan Organisasi</h1>
<p class="page-subtitle">Tinjau Himpunan/SEMA baru yang mengajukan diri untuk bisa mengelola event sendiri.</p>

<?php if (($_GET['pesan'] ?? '') === 'disetujui'): ?>
    <div class="notif notif-sukses">Organisasi disetujui. Panitia terkait sekarang bisa login.</div>
<?php elseif (($_GET['pesan'] ?? '') === 'ditolak'): ?>
    <div class="notif notif-error">Pengajuan ditolak.</div>
<?php endif; ?>

<?php if (empty($daftar_pending)): ?>
    <div class="kotak-kosong">Tidak ada pengajuan yang menunggu persetujuan saat ini.</div>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>Nama Organisasi</th>
            <th>Deskripsi</th>
            <th>Penanggung Jawab</th>
            <th>Email</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($daftar_pending as $o): ?>
        <tr>
            <td><?= h($o['nama_organisasi']) ?></td>
            <td><?= h($o['deskripsi'] ?: '-') ?></td>
            <td><?= h($o['nama_pj']) ?></td>
            <td><?= h($o['email']) ?></td>
            <td style="display:flex; gap:6px;">
                <form method="post">
                    <input type="hidden" name="id_organisasi" value="<?= (int)$o['id_organisasi'] ?>">
                    <input type="hidden" name="aksi" value="setuju">
                    <button type="submit" class="btn btn-kecil">Setujui</button>
                </form>
                <form method="post" data-confirm="Tolak pengajuan '<?= h($o['nama_organisasi']) ?>'?">
                    <input type="hidden" name="id_organisasi" value="<?= (int)$o['id_organisasi'] ?>">
                    <input type="hidden" name="aksi" value="tolak">
                    <button type="submit" class="btn btn-kecil btn-bahaya">Tolak</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php require '../includes/footer.php'; ?>
