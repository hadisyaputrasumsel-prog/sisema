# SISEMA: Sistem Seminar Mahasiswa KKL / Magang

Aplikasi web (Laravel 13 + MySQL) untuk pendaftaran seminar KKL/Magang Fakultas Ilmu Komputer, Universitas Sumatera Selatan.

## Alur

1. **Mahasiswa** membuat akun dengan email, lalu mengklik link verifikasi yang dikirim ke emailnya.
2. Mahasiswa mengisi **Formulir Pendaftaran Seminar** (nama, NIM, prodi, semester, KKL/Magang, no. HP, dosen pembimbing, judul laporan).
3. **Admin (verifikator)** mencentang 4 kelengkapan berkas:
   1. Lembar konsultasi persetujuan ujian dari dosen pembimbing
   2. Lembar penilaian pembimbing lapangan (A1 & A2)
   3. 2 eksemplar draft laporan
   4. Berita acara dan print-out lembar penilaian ujian seminar

   Jika lengkap, admin menekan **Verifikasi** dan bisa **mencetak dokumen checklist** (berkop fakultas, siap ditandatangani verifikator). Jika kurang, admin **mengembalikan** pendaftaran dengan catatan.
4. Data yang terverifikasi muncul di halaman **Ketua Program Studi**. Kaprodi menetapkan **dosen penguji, tanggal, jam, dan ruang**. Sistem menolak jadwal yang bentrok (ruang atau penguji sama pada jam yang sama). Kaprodi bisa mencetak rekap jadwal.
5. Mahasiswa menerima email di setiap perubahan status dan melihat jadwalnya di aplikasi.

## Kebutuhan server

- PHP 8.3 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `fileinfo`
- Composer 2
- MySQL 8 / MariaDB 10.6 atau lebih baru
- Akun email SMTP untuk mengirim verifikasi (misalnya email kampus atau Gmail dengan App Password)

Tidak perlu Node.js/npm, karena tampilan memakai CSS biasa (`public/css/app.css`).

## Instalasi

```bash
# 1. Pasang dependensi
composer install --no-dev --optimize-autoloader

# 2. Buat file konfigurasi
cp .env.example .env
php artisan key:generate
```

3. Buat database kosong di MySQL (misalnya `sipsem`), lalu isi bagian ini di `.env`:

```
APP_URL=https://seminar.fasilkom.uss.ac.id   # alamat aplikasi
APP_ENV=production
APP_DEBUG=false

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sipsem
DB_USERNAME=...
DB_PASSWORD=...

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=akun@gmail.com
MAIL_PASSWORD=app-password-gmail
MAIL_SCHEME=null
MAIL_FROM_ADDRESS="akun@gmail.com"
MAIL_FROM_NAME="SIPSEM Fasilkom USS"
```

```bash
# 4. Buat tabel dan data awal
php artisan migrate --seed

# 5. Optimasi untuk produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

6. Arahkan *document root* web server (Apache/Nginx/cPanel) ke folder **`public/`**. Pastikan folder `storage/` dan `bootstrap/cache/` bisa ditulisi web server.

Untuk mencoba di komputer sendiri: `php artisan serve` lalu buka http://localhost:8000. Selama `MAIL_MAILER=log`, isi email (termasuk link verifikasi) ditulis ke `storage/logs/laravel.log`, bukan dikirim.

## Akun awal (dari seeder)

| Peran | Email | Kata sandi |
|---|---|---|
| Admin (verifikator) | admin@uss.ac.id | admin12345 |
| Kaprodi Teknik Informatika | kaprodi@uss.ac.id | kaprodi12345 |

**Segera ganti** kata sandi/akun ini setelah instalasi. Admin bisa menambah akun admin dan Kaprodi lain lewat menu **Akun**. Kaprodi mengelola daftar dosen lewat menu **Dosen**.

## Pengaturan

- **Kop surat dokumen cetak**: ubah `SIPSEM_FAKULTAS`, `SIPSEM_ALAMAT`, `SIPSEM_KONTAK` di `.env`.
- **Logo**: simpan logo universitas sebagai `public/img/logo.png` (tinggi sekitar 72px). Tanpa file ini, kop memakai logo sederhana.
- **Program studi awal**: Teknik Informatika dan Sistem Informasi (`database/seeders/DatabaseSeeder.php`).
- **Item checklist berkas**: `Pendaftaran::BERKAS` di `app/Models/Pendaftaran.php`.
- Kaprodi yang akunnya punya program studi hanya melihat mahasiswa prodinya. Kaprodi tanpa prodi melihat semua.

## Struktur penting

| File | Isi |
|---|---|
| `routes/web.php` | Semua halaman dan hak akses per peran |
| `app/Http/Controllers/AuthController.php` | Registrasi, login, verifikasi email, lupa sandi |
| `app/Http/Controllers/MahasiswaController.php` | Formulir & status mahasiswa |
| `app/Http/Controllers/AdminController.php` | Checklist berkas, cetak, kelola akun |
| `app/Http/Controllers/KaprodiController.php` | Penjadwalan ujian, data dosen, rekap jadwal |
| `resources/views/cetak/` | Template dokumen cetak (checklist & rekap jadwal) |
| `tests/Feature/AlurSeminarTest.php` | Uji otomatis alur lengkap (`php artisan test`) |

## Deploy ke Portainer (Docker Compose Stack)

1. Push proyek `sipsem/` ini ke repository Git (GitHub/GitLab), atau salin folder ke server.
2. Di **Portainer**, buka **Stacks** → **Add stack**:
   - **Name**: `sisema`
   - **Build method**: pilih **Repository** (arahkah ke repo Git Anda, Compose path: `docker-compose.yml`) atau **Upload / Web editor** dari `docker-compose.yml`.
3. Isi **Environment variables** di Portainer:
   - `APP_KEY`: buat dengan `php artisan key:generate --show` (contoh: `base64:...`)
   - `APP_URL`: alamat domain/IP server Anda (contoh: `https://seminar.uss.ac.id`)
   - `APP_PORT`: port host yang dipakai (default `8080`)
   - `DB_PASSWORD` & `MYSQL_ROOT_PASSWORD`: ganti dengan kata sandi yang kuat
4. Klik **Deploy the stack**. Container otomatis menunggu MySQL siap, menjalankan `migrate --force`, mengisi data awal (prodi, 38 dosen, akun Admin & Kaprodi) jika database masih kosong, dan mengaktifkan cache produksi.
5. Setelah login sebagai Admin (`admin@uss.ac.id` / `admin12345`), segera ganti kata sandi dan atur **Pengaturan Email (SMTP)** lewat menu Admin agar verifikasi email berjalan otomatis.
