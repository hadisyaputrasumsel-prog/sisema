---
name: konfigurasi-email-smtp
description: >-
  Panduan implementasi pengaturan email dan SMTP dinamis di Laravel melalui panel
  Admin (disimpan terenkripsi di database), lengkap dengan tombol uji kirim email
  dan panduan SMTP Gmail/Google Workspace, cPanel, serta Microsoft 365. Gunakan
  skill ini saat diminta membuat atau memperbaiki fitur konfigurasi email/SMTP di
  aplikasi Laravel.
---

# Konfigurasi Email & SMTP Dinamis (Laravel)

Skill ini menjelaskan cara membuat halaman **Pengaturan Email & SMTP** di panel Admin agar konfigurasi pengiriman email dapat diubah langsung dari web tanpa mengedit file `.env`.

## 1. Tabel & Model `Setting`

1. Buat tabel `settings` dengan kolom `key` (primary string) dan `value` (nullable string).
2. Di model `Setting`:
   - Simpan `mail_password` menggunakan `Crypt::encryptString(...)` dan baca dengan `Crypt::decryptString(...)`.
   - Sediakan default awal yang aman di form (`smtp.gmail.com` port `587` bila nilai Laravel masih `127.0.0.1` / `2525`).
   - Buat method `Setting::applyMailConfig()` yang:
     1. Mengecek `Schema::hasTable('settings')` di dalam `try/catch` agar aman sebelum migrasi.
     2. Mengisi `config(['mail.default' => ...])`, `mail.mailers.smtp.{host,port,scheme,username,password}`, dan `mail.from.{address,name}`.
     3. Memanggil `app('mail.manager')->forgetMailers()` agar cache transport Symfony/Laravel langsung diperbarui.

## 2. Penerapan Saat Boot (`AppServiceProvider`)

Panggil `Setting::applyMailConfig()` di `AppServiceProvider::boot()` agar seluruh email sistem (verifikasi, reset kata sandi, dan notifikasi) memakai pengaturan database terbaru.

## 3. Halaman & Uji Kirim Email Admin

1. **Simpan Pengaturan (`POST /admin/pengaturan`)**:
   - Validasi `mail_mailer` (`log` | `smtp`), `mail_host`, `mail_port`, `mail_scheme` (`smtp` | `smtps` | nullable), `mail_username`, `mail_password` (opsional saat update), `mail_from_address`, `mail_from_name`.
   - Panggil `Setting::applyMailConfig()` segera setelah disimpan.
2. **Uji Kirim Email (`POST /admin/pengaturan/tes-email`)**:
   - Panggil `Setting::applyMailConfig()` lalu kirim email percobaan dengan `Mail::raw(...)` di dalam `try/catch (\Throwable $e)` agar pesan error koneksi/autentikasi SMTP tampil jelas ke Admin.

## 4. Panduan Provider SMTP Umum

- **Gmail / Google Workspace**: host `smtp.gmail.com`, port `587` (`smtp` / STARTTLS) atau `465` (`smtps`), username email lengkap, password wajib **App Password 16 digit** (Verifikasi 2 Langkah aktif → `myaccount.google.com/apppasswords`).
- **Hosting / cPanel**: host `mail.<domain>` (sesuai *Outgoing Server* cPanel), port `465` (`smtps`) atau `587` (`smtp`).
- **Microsoft 365**: host `smtp.office365.com`, port `587` (`smtp`).
- **Produksi**: pastikan `APP_URL` di `.env` server diisi sesuai domain asli agar link verifikasi di dalam email mengarah ke alamat yang benar.

## 5. Verifikasi

Uji dengan fitur test: simpan pengaturan SMTP lewat `POST /admin/pengaturan`, lalu pastikan `config('mail.default')`, `config('mail.mailers.smtp.host')`, dan `config('mail.mailers.smtp.password')` terperbarui sesuai input.
