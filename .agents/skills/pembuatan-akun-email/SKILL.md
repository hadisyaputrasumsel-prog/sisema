---
name: pembuatan-akun-email
description: >-
  Panduan implementasi alur pembuatan akun berbasis email di Laravel lengkap dengan
  verifikasi email bertanda tangan (MustVerifyEmail), reset kata sandi, pengaturan
  SMTP dinamis, dan pengujian otomatis. Gunakan skill ini saat diminta membuat
  atau memodifikasi fitur registrasi akun berbasis email di aplikasi Laravel.
---

# Pembuatan Akun Berbasis Email (Laravel)

Skill ini merangkum pola standar untuk membangun sistem registrasi akun pengguna berbasis email lengkap dengan verifikasi email, lupa/reset kata sandi, serta dukungan pengiriman email lokal maupun SMTP produksi.

## 1. Model & Database

1. Pastikan model `User` mengimplementasikan `Illuminate\Contracts\Auth\MustVerifyEmail`:
   ```php
   class User extends Authenticatable implements MustVerifyEmail
   ```
2. Pastikan tabel `users` memiliki kolom `email` (unique), `email_verified_at` (nullable timestamp), dan `password` (di-cast `'hashed'`).
3. Tambahkan kolom identitas tambahan (mis. `role`, `nim`, `no_hp`, `prodi_id`) pada `$fillable` bila diperlukan.

## 2. Routing & Middleware

Pisahkan route ke dalam tiga kelompok di `routes/web.php`:

1. **Tamu (`middleware('guest')`)**:
   - `GET/POST /daftar-akun` (`register`, dengan `throttle:10,1`)
   - `GET/POST /masuk` (`login`, dengan `throttle:10,1`)
   - `GET/POST /lupa-sandi` (`password.request`, `password.email` dengan `throttle:5,1`)
   - `GET/POST /atur-ulang-sandi/{token}` (`password.reset`, `password.update`)
2. **Sudah Login (`middleware('auth')`)**:
   - `POST /keluar` (`logout`)
   - `GET /verifikasi-email` (`verification.notice`)
   - `GET /verifikasi-email/{id}/{hash}` (`verification.verify`, wajib `middleware('signed')`)
   - `POST /verifikasi-email/kirim-ulang` (`verification.send`, dengan `throttle:6,1`)
3. **Terverifikasi (`middleware(['auth', 'verified'])`)**:
   - Seluruh halaman utama aplikasi ditempatkan di dalam grup ini agar pengguna yang belum mengklik link verifikasi otomatis diarahkan ke `verification.notice`.

## 3. Logika Controller (`AuthController`)

1. **Registrasi**:
   - Validasi `email` (`required`, `email`, `unique:users,email`) dan `password` (`required`, `confirmed`, `Password::min(8)`).
   - Simpan user baru, lalu panggil `event(new Registered($user))` agar Laravel mengirim email verifikasi.
   - Login-kan user (`Auth::login($user)`) dan arahkan ke `route('verification.notice')`.
2. **Verifikasi**:
   - `verify(EmailVerificationRequest $request)` memanggil `$request->fulfill()` lalu mengarahkan ke halaman utama peran masing-masing.
   - `resendVerification()` memanggil `$request->user()->sendEmailVerificationNotification()`.
3. **Lupa Kata Sandi**:
   - Kembalikan pesan sukses yang sama baik email terdaftar maupun tidak, agar daftar email pengguna tidak bocor.

## 4. Teks Email & Konfigurasi Pengiriman

1. **Bahasa Indonesia di `AppServiceProvider::boot()`**:
   - Kustomisasi `VerifyEmail::toMailUsing(...)` dan `ResetPassword::toMailUsing(...)` menggunakan `MailMessage`.
2. **Mode Lokal vs Produksi**:
   - **Lokal**: gunakan `MAIL_MAILER=log` di `.env`; link verifikasi tertulis di `storage/logs/laravel.log`.
   - **Produksi**: wajib set `APP_URL` sesuai domain asli aplikasi dan gunakan `MAIL_MAILER=smtp` (atau simpan pengaturan SMTP terenkripsi di database dan panggil `app('mail.manager')->forgetMailers()` setiap kali konfigurasi diubah).
   - Jika memakai Gmail / Google Workspace, aktifkan **Verifikasi 2 Langkah** dan gunakan **App Password 16 digit** sebagai password SMTP (`smtp.gmail.com`, port `587`).

## 5. Verifikasi & Pengujian Otomatis

Pastikan uji fitur (`tests/Feature/`) mencakup:

1. `POST /daftar-akun` mengarahkan ke `verification.notice` dan mengirim `Illuminate\Auth\Notifications\VerifyEmail`.
2. Akses halaman terproteksi sebelum verifikasi diarahkan ke `verification.notice`.
3. Mengakses `URL::temporarySignedRoute('verification.verify', ...)` menandai `hasVerifiedEmail() === true` dan mengizinkan akses ke halaman utama.
4. Jalankan `php artisan test` untuk memastikan semua assertion lulus.
