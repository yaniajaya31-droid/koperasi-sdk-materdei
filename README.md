
# Sistem Informasi Koperasi SDK Mater Dei

Aplikasi POS & manajemen koperasi sekolah berbasis **PHP 8 + MySQL** (tanpa framework), menggunakan **PDO Prepared Statements**, **Vanilla JS**, dan **Chart.js**.

## Cara Instalasi (XAMPP)

### 1. Install XAMPP
Download dari https://www.apachefriends.org/ lalu install. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.

### 2. Letakkan Folder Project
Ekstrak ZIP ini ke:
C:\xampp\htdocs\koperasi_sdk_materdei

(Linux/Mac: `/opt/lampp/htdocs/koperasi_sdk_materdei`)

### 3. Import Database
1. Buka browser → http://localhost/phpmyadmin
2. Klik database `koperasi_sdk_materdei` → tab **Import**
3. Pilih file `database/database.sql` → klik **Go**
4. Database terbuat lengkap dengan data dummy

### 4. Konfigurasi
Edit `config/db.php` jika perlu:

define('DB_HOST', 'localhost');
define('DB_NAME', 'koperasi_sdk_materdei');
define('DB_USER', 'root');
define('DB_PASS', '');


Edit `config/config.php` jika nama folder berbeda:
define('BASE_URL', 'http://localhost/koperasi_sdk_materdei');


### 5. Install Composer & Library

cd C:\xampp\htdocs\koperasi_sdk_materdei
composer require phpoffice/phpspreadsheet


### 6. Buka Aplikasi

http://localhost/koperasi_sdk_materdei


### 7. Akun Default
| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `Admin@1234` |
| Kepala Sekolah | `kepsek` | `Kepsek@1234` |
| Pegawai/Kasir | `pegawai` | `Pegawai@1234` |

> ⚠️ **Segera ganti password** setelah login pertama kali!



## Fitur Lengkap

### 🔐 Keamanan
- Bcrypt password (`password_hash` / `password_verify`)
- CSRF token di semua form POST
- Validasi role di sisi server setiap halaman & API
- Session regenerate setelah login (anti session fixation)
- Rate limit login 5x → kunci 15 menit
- Folder `config/`, `api/`, `backups/`, `exports/` diproteksi `.htaccess`
- PDO Prepared Statement (anti SQL Injection)
- Sanitasi semua input
- Validasi password kuat (min 8 karakter, huruf besar, angka, simbol)

### 📊 Dashboard
- Omzet hari ini & total
- Jumlah transaksi
- Stok menipis counter + detail tabel
- Grafik tren 7 hari & 6 bulan terakhir
- Top 5 produk terlaris

### 📦 Stok & Barang
- CRUD barang (admin), view (semua)
- Import barang via Excel (.xlsx) dengan dropdown kategori
- Kartu Stok — riwayat mutasi masuk/keluar per barang
- Stock Opname — penyesuaian stok manual + alasan selisih
- Restock / persediaan + riwayat
- Notifikasi stok menipis otomatis
- Filter & search barang, pagination

### 🛒 Transaksi POS
- Pilih produk, keranjang, kembalian otomatis
- Loading state saat proses transaksi
- Toast notification (tidak pakai alert browser)
- Cetak struk transaksi
- Riwayat transaksi + detail + batal (stok dikembalikan otomatis)

### 📈 Laporan & Keuangan
- Laporan keuangan: Pendapatan, HPP, Laba Bersih
- Grafik penjualan bulanan (Chart.js)
- Top produk terlaris
- Penjualan per pegawai
- Export Excel (.xls)
- Export / Cetak PDF (print-friendly)

### 👥 User & Profil
- Manajemen user (admin): tambah, edit, hapus, cari
- Ganti password sendiri (validasi password kuat)
- Foto profil user
- Histori login per user
- Log aktivitas (update profil, ganti password)
- Show/hide password + indikator kekuatan

### ⚙️ Pengaturan & Sistem
- Pengaturan aplikasi (nama sekolah, alamat, telepon, footer struk)
- Backup database (.sql) download langsung
- Responsive mobile (sidebar collapse, grid responsif)
- Menu aktif sidebar
- Pagination di semua halaman list



## Struktur Folder

koperasi_sdk_materdei/
├── config/               # db.php, config.php (.htaccess protected)
├── includes/             # auth.php, functions.php, header.php, footer.php
├── assets/css/js/img/
├── pages/
│   ├── auth/             # login, logout
│   ├── dashboard/        # statistik + chart
│   ├── barang/           # CRUD barang + pagination + filter stok
│   ├── import/           # Import Excel (.xlsx) + template generator
│   ├── kartu_stok/       # Kartu stok / mutasi per barang
│   ├── stock_opname/     # Stock opname + alasan selisih
│   ├── kategori/         # CRUD kategori
│   ├── persediaan/       # restock + riwayat
│   ├── pos/              # POS, struk, riwayat, detail
│   ├── laporan/          # laporan laba rugi + export
│   ├── user/             # CRUD user + histori login
│   ├── profil/           # profil, ubah password, log aktivitas
│   ├── pengaturan/       # pengaturan aplikasi
│   └── sistem/           # backup DB
├── api/                  # transaksi.php (.htaccess protected)
├── vendor/               # Composer dependencies
├── database/
│   └── database.sql
├── backups/              # (.htaccess protected)
├── exports/              # (.htaccess protected)
├── composer.json
└── README.md




## Keamanan Tambahan untuk Hosting
Sebelum upload ke hosting:
1. Ganti `DB_HOST`, `DB_USER`, `DB_PASS` di `config/db.php`
2. Ganti `BASE_URL` di `config/config.php` sesuai domain
3. Pastikan PHP versi 8+ di hosting
4. Ganti semua password default
5. Hapus file `pages/import/generate_template.php` (hanya untuk development)



## Lisensi
Free untuk SDK Mater Dei dan turunannya.
