# AgendaKampus

Sistem Manajemen & Pendaftaran Event Internal Kampus (PHP native + MySQL).

## Cara Menjalankan (XAMPP)

1. Salin folder `agendakampus/` ke `htdocs/` (mis. `C:\xampp\htdocs\agendakampus`).
2. Buka **phpMyAdmin**, import file `database.sql` (ini otomatis membuat database `agendakampus` beserta data contoh).
3. Sesuaikan kredensial database di `config.php` jika perlu (default: host `localhost`, user `root`, tanpa password).
4. Jalankan Apache & MySQL dari XAMPP Control Panel.
5. Buka `http://localhost/agendakampus/` di browser.

## Akun Contoh (password sama untuk semua: `password123`)

| Email | Role | Organisasi |
|---|---|---|
| admin.sema@kampus.ac.id | panitia | SEMA Universitas |
| admin.hmsi@kampus.ac.id | panitia | Himpunan Mahasiswa Sistem Informasi |
| hera@kampus.ac.id | mahasiswa | - |

Atau buat akun mahasiswa baru sendiri lewat halaman **Daftar Akun**.

## Struktur Folder

```
agendakampus/
├── config.php              # Koneksi database + start session
├── database.sql            # Skema database + data contoh
├── index.php                # Landing page publik (baca cookie kategori favorit)
├── login.php / register.php / logout.php
├── event_detail.php         # Detail 1 event
├── daftar.php                # Proses pendaftaran (Create)
├── dashboard.php             # "Event Saya" milik mahasiswa (Read)
├── batal_daftar.php          # Batalkan pendaftaran (Delete/soft-delete)
├── includes/
│   ├── functions.php         # Fungsi session, cookie, helper
│   ├── header.php / footer.php
├── assets/
│   ├── css/style.css
│   └── js/main.js
└── admin/                    # Area panitia (role = panitia)
    ├── index.php              # Daftar event milik organisasi (Read)
    ├── event_form.php         # Tambah & Edit event (Create + Update)
    ├── event_delete.php       # Hapus event (Delete)
    └── peserta.php            # Daftar peserta + tandai hadir (Read + Update)
```

## Ringkasan Alur Kerja

### 1. Mahasiswa
- Buka `index.php` → melihat semua event published.
- Klik kategori (mis. "Workshop") → PHP menyimpan hitungan klik ke **cookie**
  `agendakampus_kategori` (30 hari) lewat `catat_klik_kategori()` di `functions.php`.
  JavaScript (`main.js`) juga mencatat kategori terakhir diklik di sisi client
  sebagai lapisan tambahan.
- Kunjungan berikutnya ke `index.php` tanpa filter → event dari kategori
  dengan klik terbanyak (`kategori_favorit()`) otomatis diprioritaskan di atas.
- Untuk mendaftar, mahasiswa harus **login** (session dimulai di `login.php`,
  dicek di `require_role('mahasiswa')`).
- `daftar.php` melakukan INSERT ke tabel `pendaftaran` dalam transaksi
  (`begin_transaction` + `FOR UPDATE`) supaya kuota tidak bisa "kebobolan"
  kalau banyak yang mendaftar bersamaan. Kalau kuota penuh, status otomatis
  jadi `waiting`.
- `dashboard.php` menampilkan riwayat pendaftaran (Read), dan mahasiswa bisa
  membatalkan lewat `batal_daftar.php` (status diubah jadi `batal`, bukan
  dihapus permanen — supaya riwayat tetap ada).

### 2. Panitia (SEMA/Himpunan)
- Login dengan akun role `panitia` → diarahkan ke `admin/index.php`.
- Session menyimpan `id_organisasi` panitia, jadi setiap query event otomatis
  difilter hanya menampilkan event milik organisasinya sendiri (tidak bisa
  melihat/mengedit event organisasi lain).
- CRUD Event:
  - **Create**: `admin/event_form.php` (tanpa `?id=`) → INSERT.
  - **Read**: `admin/index.php` menampilkan tabel semua event miliknya.
  - **Update**: `admin/event_form.php?id=X` → form terisi otomatis, submit → UPDATE.
  - **Delete**: tombol "Hapus" di `admin/index.php` → POST ke `admin/event_delete.php`
    (dengan konfirmasi JavaScript `data-confirm` sebelum submit).
- `admin/peserta.php` menampilkan siapa saja yang mendaftar ke satu event,
  dan panitia bisa menandai peserta "Hadir" (Update status pendaftaran).

### 3. Pengajuan Organisasi Baru (Self-Service + Approval)
- Perwakilan Himpunan/SEMA yang **belum terdaftar** bisa mengajukan diri lewat
  halaman `ajukan_organisasi.php` (link "Ajukan Organisasi" muncul di navbar
  untuk pengunjung yang belum login).
- Form ini membuat 2 hal sekaligus dalam satu transaksi:
  1. Baris baru di tabel `organisasi` dengan `status = 'pending'`
  2. Akun panitia baru di tabel `users` yang terhubung ke organisasi tsb.
- Selama status masih `pending` (atau `ditolak`), akun panitia itu **tidak
  bisa login** — `login.php` mengecek status organisasi lewat JOIN sebelum
  mengizinkan sesi dibuat, dan menampilkan pesan yang sesuai.
- Akun **Super Admin** (role `superadmin`) login dan diarahkan ke
  `admin/persetujuan.php`, yang menampilkan semua organisasi berstatus
  `pending` beserta data penanggung jawabnya. Super Admin klik **Setujui**
  (status → `disetujui`, panitia bisa langsung login & buat event) atau
  **Tolak** (status → `ditolak`).
- Login Super Admin contoh: `superadmin.sema@kampus.ac.id` / `super123`.

### 4. Keamanan yang Diterapkan
- Semua query database pakai **prepared statement** (`mysqli::prepare` +
  `bind_param`) untuk mencegah SQL Injection.
- Semua output ke HTML dibungkus fungsi `h()` (alias `htmlspecialchars`)
  untuk mencegah XSS.
- Password disimpan dengan `password_hash()` / diverifikasi dengan
  `password_verify()` — tidak pernah disimpan dalam bentuk teks biasa.
- `session_regenerate_id(true)` dipanggil saat login untuk mencegah session
  fixation.
- Setiap halaman admin memvalidasi `id_organisasi` di session, bukan hanya
  role, supaya panitia satu organisasi tidak bisa mengubah event organisasi lain.
