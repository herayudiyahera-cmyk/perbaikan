/**
 * main.js
 * 1. Mencatat klik kategori langsung di browser (document.cookie) sebagai
 *    lapisan tambahan di sisi client -- cookie utama tetap dikelola PHP
 *    lewat fungsi catat_klik_kategori() saat link kategori dibuka
 *    (parameter ?kategori=... di index.php).
 * 2. Konfirmasi sebelum aksi hapus (event / batal pendaftaran).
 */

document.addEventListener('DOMContentLoaded', function () {

    // --- 1. Tandai kategori favorit yang sedang aktif di UI ---
    const filterLinks = document.querySelectorAll('.filter-kategori a[data-kategori]');
    filterLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            // Cookie penanda ringan di sisi client, umur 30 hari.
            // Cookie "sebenarnya" tetap disimpan server saat halaman baru dimuat.
            const kategori = link.getAttribute('data-kategori');
            const tanggalKedaluwarsa = new Date();
            tanggalKedaluwarsa.setTime(tanggalKedaluwarsa.getTime() + 30 * 24 * 60 * 60 * 1000);
            document.cookie = 'agendakampus_kategori_terakhir=' + encodeURIComponent(kategori) +
                '; expires=' + tanggalKedaluwarsa.toUTCString() + '; path=/';
        });
    });

    // --- 2. Konfirmasi aksi berbahaya (hapus event / batal daftar) ---
    document.querySelectorAll('[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const pesan = form.getAttribute('data-confirm') || 'Yakin ingin melanjutkan?';
            if (!confirm(pesan)) {
                e.preventDefault();
            }
        });
    });

    // --- 3. Validasi sederhana: tanggal tutup daftar harus sebelum tanggal mulai ---
    const formEvent = document.querySelector('#form-event');
    if (formEvent) {
        formEvent.addEventListener('submit', function (e) {
            const mulai = new Date(formEvent.tanggal_mulai.value);
            const tutup = new Date(formEvent.tanggal_tutup_daftar.value);
            if (tutup >= mulai) {
                alert('Tanggal tutup pendaftaran harus SEBELUM tanggal mulai acara.');
                e.preventDefault();
            }
        });
    }
});
