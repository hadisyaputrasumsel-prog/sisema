# DOKUMEN BLUEPRINT, SRS, RANCANGAN & DESAIN SISTEM
## SISEMA — Sistem Seminar & Persuratan Mahasiswa
**Institusi:** Universitas Sumatera Selatan  
**Repositori:** `sipsem` (`main`)  
**Versi Dokumen:** 1.0 (Terakhir diperbarui: 23 Desember 2026)  
**Target Pembaca:** Developer, Maintainer, Administrator Sistem, dan Pengembang Selanjutnya

---

## DAFTAR ISI
1. [BAB 1 — Blueprint Sistem](#bab-1--blueprint-sistem)
2. [BAB 2 — Software Requirements Specification (SRS)](#bab-2--software-requirements-specification-srs)
3. [BAB 3 — Rancangan Basis Data & Alur Sistem](#bab-3--rancangan-basis-data--alur-sistem)
4. [BAB 4 — Desain Antarmuka (UI/UX), Rute & Keamanan](#bab-4--desain-antarmuka-uiux-rute--keamanan)
5. [BAB 5 — Panduan Pengembangan, Pengujian & Deployment](#bab-5--panduan-pengembangan-pengujian--deployment)

---

## BAB 1 — BLUEPRINT SISTEM

### 1.1 Visi & Ruang Lingkup
**SISEMA** adalah aplikasi web terintegrasi untuk mengelola seluruh siklus administrasi seminar akademik (**KKL, Magang, Proposal Skripsi, Skripsi**, serta jenis seminar dinamis lainnya) dan **pengajuan surat pengantar** (Penelitian, Magang/KKL, dan jenis surat dinamis lainnya) di lingkungan fakultas/universitas, mulai dari pendaftaran mahasiswa hingga arsip dokumen pasca-seminar.

### 1.2 Stack Teknologi
| Lapisan | Teknologi | Keterangan |
|---|---|---|
| **Backend & Framework** | PHP `^8.3`, Laravel `^13.17` | Konfigurasi aplikasi di `bootstrap/app.php` & `config/sipsem.php` |
| **Frontend** | Blade Templates, Vanilla JS, CSS Kustom (`public/css/app.css`) | Tanpa build-step berat; HTML5 Canvas untuk crop foto, `MediaRecorder` untuk pesan suara |
| **Basis Data** | MySQL / MariaDB (Produksi), SQLite `:memory:` (Pengujian) | 31 file migrasi di `database/migrations/` |
| **Penyimpanan Berkas** | Disk `local` (`storage/app/private`) | Semua berkas sensitif disaji ulang lewat controller terotorisasi |
| **Notifikasi & Email** | Laravel Database Notifications + SMTP Dinamis (`Setting::applyMailConfig()`) | Konfigurasi SMTP tersimpan terenkripsi di tabel `settings` |
| **Runtime & Deploy** | Docker (Apache + PHP 8.3) / Portainer | Otomatis menjalankan `php artisan migrate --force` saat startup |
| **Pengujian** | PHPUnit `^12.5` (`tests/Feature/AlurSeminarTest.php`) | 41 test kasus end-to-end |

### 1.3 Aktor & Matriks Hak Akses (RBAC)
Peran disimpan pada kolom `users.role` (`App\Models\User::ROLES`):

| Peran (`role`) | Beranda Default (`homeRoute()`) | Tanggung Jawab & Hak Akses Utama |
|---|---|---|
| **`superadmin`** | `admin.mahasiswa` | Mengelola **Daftar Mahasiswa**, **Daftar Ruangan**, **Akun Petugas & Dosen**, **Pengaturan Email (SMTP)**, **Lokasi & Aktivitas Pengguna** (`/admin/lokasi-pengguna`), **Masuk ke Semua Akun (Impersonasi)**, serta memiliki akses penuh ke seluruh fitur `admin`. |
| **`admin`** | `admin.index` | **Verifikasi Berkas Seminar** (checklist, kembalikan, cetak formulir), **Kelola Jenis Seminar**, **Kelola Periode Aktif**, **Surat Pengantar** (kelola jenis surat, TTD Dekan, generate cetak, upload scan cap), **Tanggal Penting**, **Daftar Mahasiswa**, dan **Akun Petugas & Dosen** (kecuali akun `superadmin`). |
| **`kaprodi`** | `kaprodi.index` | **Penjadwalan Ujian Seminar** per prodi (atur draf, cek bentrok ruang/penguji, publish bertahap dengan nomor `dokumen_jadwal` permanen, cetak rekap jadwal dengan scan TTD), **Bimbingan Dosen**, **Pedoman Seminar**, **Data Dosen**, **Isi Berita Acara** (jika pembimbing belum mengisi), dan **Dokumen Pasca-Seminar**. |
| **`dosen`** | `dosen.index` | Melihat daftar **Mahasiswa Bimbingan** & **Jadwal Menguji** (sebagai Ketua Penguji / Penguji), menginput **Berita Acara & Nilai** + multi-lampiran scan, serta mengunggah **Lembar Perbaikan / Dokumen Pasca-Seminar**. |
| **`mahasiswa`** | `mahasiswa.index` | Mendaftar seminar (multi-jenis & multi-periode), melihat status & **Cetak Jadwal**, **Upload Kelengkapan Pasca-Seminar**, mengajukan & mengunduh **Surat Pengantar**, mengunduh **Pedoman**, mengubah **Email** & **Password**. |
| **Semua Peran Terverifikasi** | — | **Profil & Password** (termasuk editor **Zoom & Crop Foto Profil**), **Notifikasi Lonceng**, dan **Chat Internal** (teks, gambar, file, pesan suara). |

### 1.4 Arsitektur Direktori Kode
```text
sipsem/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AdminController.php              # Verifikasi, Periode, Jenis Seminar, Mahasiswa, Ruangan, Akun, SMTP, Lokasi, Impersonasi
│   │   │   ├── AuthController.php               # Login, Register Mahasiswa, Verifikasi Email, Reset & Ubah Password, Foto Profil, Lokasi GPS, Kembali Superadmin
│   │   │   ├── ChatController.php               # Chat kontekstual per peran, polling JSON, lampiran gambar/file/suara
│   │   │   ├── DokumenPascaSeminarController.php# Upload/unduh/hapus Lembar Perbaikan & Kelengkapan Mahasiswa
│   │   │   ├── DosenController.php              # Dashboard Pembimbing & Penguji, Input & Scan Berita Acara
│   │   │   ├── KaprodiController.php            # Penjadwalan anti-bentrok, Publish dokumen permanen, Cetak, Bimbingan, Pedoman, Data Dosen
│   │   │   ├── MahasiswaController.php          # Pendaftaran seminar, upload berkas, cetak jadwal, ubah email & password
│   │   │   └── SuratPengantarController.php     # Pengajuan surat mahasiswa, CRUD Jenis Surat, TTD Dekan, Cetak & Upload scan
│   │   └── Middleware/
│   │       ├── Role.php                         # Pembatasan akses berdasarkan parameter role:...
│   │       └── TrackUserActivity.php            # Pencatatan last_seen_at, last_ip, last_user_agent (throttled 1 menit)
│   ├── Models/
│   │   ├── DokumenPascaSeminar.php
│   │   ├── Dosen.php
│   │   ├── Pedoman.php
│   │   ├── Pendaftaran.php
│   │   ├── Pesan.php
│   │   ├── Prodi.php
│   │   ├── Setting.php                          # Key-value store + konfigurasi JSON (jenis_seminar, jenis_surat, ruangan, tanggal_penting, SMTP)
│   │   ├── SuratPengantar.php
│   │   └── User.php
│   └── Notifications/
│       ├── NotifikasiPetugas.php
│       ├── NotifikasiSuratPengantar.php
│       └── StatusPendaftaran.php
├── config/sipsem.php                            # Kop surat default, tahun akademik, periode, daftar ruangan awal
├── database/
│   ├── migrations/                              # 31 migrasi kronologis
│   └── seeders/DatabaseSeeder.php               # Data awal Prodi, 38 Dosen, akun Superadmin, Admin, dan Kaprodi tiap prodi
├── docs/BLUEPRINT_SRS_RANCANGAN_DESAIN.md       # Dokumen ini
├── public/css/app.css                           # Stylesheet utama + aturan responsif Android & iPhone
├── resources/views/                             # Blade templates per domain peran
├── routes/web.php                               # Definisi seluruh rute aplikasi
└── tests/Feature/AlurSeminarTest.php            # Suite pengujian otomatis end-to-end
```

---

## BAB 2 — SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

### 2.1 Kebutuhan Fungsional

#### A. Autentikasi, Profil & Keamanan (`FR-AUTH`)
| ID | Kebutuhan | Implementasi |
|---|---|---|
| `FR-AUTH-01` | Registrasi mandiri khusus mahasiswa dengan verifikasi email. | `AuthController::register`, `Registered` event |
| `FR-AUTH-02` | Login, logout, lupa kata sandi, dan atur ulang kata sandi via email. | `AuthController::login`, `sendReset`, `reset` |
| `FR-AUTH-03` | Semua akun dapat mengubah password dan mengunggah/mengganti/menghapus foto profil dengan editor **Zoom (+/-), geser, & Crop lingkaran**. | `AuthController::showPassword`, `simpanFoto`, `partials/foto-profil.blade.php` |
| `FR-AUTH-04` | Mahasiswa dapat mengubah email akun (wajib verifikasi ulang) dan password. | `MahasiswaController::email`, `simpanEmail`, `password`, `simpanPassword` |

#### B. Pendaftaran Seminar & Kelengkapan (`FR-MHS` & `FR-ADM`)
| ID | Kebutuhan | Implementasi |
|---|---|---|
| `FR-MHS-01` | Mahasiswa dapat mendaftar seminar sesuai jenis yang tersedia; mahasiswa dapat mendaftar lebih dari 1 jenis seminar pada periode aktif. | `MahasiswaController::simpan` |
| `FR-MHS-02` | Form pendaftaran menyesuaikan otomatis kebutuhan **Pembimbing 2** dan **slot berkas unggahan** berdasarkan konfigurasi jenis seminar. | `Pendaftaran::butuhDuaPembimbing()`, `berkasUnggahUntuk()` |
| `FR-ADM-01` | Admin dapat memfilter pendaftaran berdasarkan status, prodi, jenis, periode, berita acara, dan pencarian teks. | `AdminController::index` |
| `FR-ADM-02` | Admin dapat melakukan **Checklist Verifikasi** (meneruskan ke Kaprodi) atau **Mengembalikan** pendaftaran dengan catatan perbaikan, serta mencetak formulir checklist. | `AdminController::verifikasi`, `kembalikan`, `cetak` |
| `FR-ADM-03` | Admin dapat **Menambah, Mengubah, dan Menghapus Jenis Pendaftaran Seminar** beserta aturan 2 pembimbing dan daftar berkas unggahan. | `AdminController::tambahJenisSeminar`, `ubahJenisSeminar`, `hapusJenisSeminar` |

#### C. Penjadwalan Kaprodi & Berita Acara (`FR-KPR` & `FR-DSN`)
| ID | Kebutuhan | Implementasi |
|---|---|---|
| `FR-KPR-01` | Kaprodi menetapkan draf jadwal (tanggal, jam mulai/selesai, ruang, ketua penguji, penguji) dengan **validasi anti-bentrok** (ruang, penguji, atau ketua penguji di jam bertumpukan pada tanggal sama). | `KaprodiController::simpan`, `cekBentrok()` |
| `FR-KPR-02` | Kaprodi dapat memilih sebagian/semua draf lewat checkbox untuk di-**Publish** menjadi dokumen jadwal permanen (`dokumen_jadwal` bernomor urut), dengan opsi kirim/tanpa kirim email ke mahasiswa, pembimbing, penguji, dan admin. | `KaprodiController::finalkanSemua` |
| `FR-KPR-03` | Kaprodi dapat mengunggah scan TTD, mengatur tanggal cetak, dan mencetak rekap jadwal lanskap per nomor dokumen. | `KaprodiController::simpanTtd`, `cetakJadwal` |
| `FR-KPR-04` | Kaprodi dapat memantau **Bimbingan Dosen**, mengunggah/menghapus **Pedoman Seminar**, dan mengelola status aktif **Data Dosen** prodinya. | `KaprodiController::bimbingan`, `pedoman`, `dosen` |
| `FR-DSN-01` | Dosen Pembimbing & Kaprodi (jika dosen belum mengisi) dapat menginput **Berita Acara Hasil Ujian** (tanggal, status lulus/tidak, nilai huruf & angka, serta multi-file scan lampiran). | `DosenController::beritaAcara`, `simpanBeritaAcara` |

#### D. Dokumen Pasca-Seminar (`FR-PASCA`)
| ID | Kebutuhan | Implementasi |
|---|---|---|
| `FR-PASCA-01` | Untuk seminar berstatus `terjadwal`, Kaprodi, Pembimbing, dan Penguji dapat mengunggah dokumen pasca-seminar (mis. **Lembar Perbaikan**, **Catatan Revisi**, **Lembar Pengesahan**). | `DokumenPascaSeminarController::simpan` (`kategori = dari_petugas`) |
| `FR-PASCA-02` | Mahasiswa dapat mengunduh dokumen perbaikan dari pembimbing/kaprodi dan mengunggah dokumen **Kelengkapan Seminar** (mis. **Laporan Revisi Final**, **Lembar Perbaikan Bertandatangan**). | `DokumenPascaSeminarController::simpan` (`kategori = kelengkapan_mahasiswa`) |
| `FR-PASCA-03` | Unggahan baru otomatis mengirim notifikasi lonceng & email ke pihak terkait. | `NotifikasiPetugas` (`pasca_petugas`, `pasca_mahasiswa`) |

#### E. Surat Pengantar (`FR-SRT`)
| ID | Kebutuhan | Implementasi |
|---|---|---|
| `FR-SRT-01` | Mahasiswa dapat mengajukan Surat Pengantar (Penelitian, Magang/KKL, atau jenis custom), mengedit saat status menunggu/dikembalikan, dan mengunduh scan surat bertanda tangan Dekan saat selesai. | `SuratPengantarController::mahasiswaSimpan`, `unduh` |
| `FR-SRT-02` | Admin dapat **Menambah, Mengubah, dan Menghapus Jenis Surat** (mengatur perlu/tidaknya field Judul dan Tanggal Mulai/Selesai). | `SuratPengantarController::adminTambahJenis`, `adminUbahJenis`, `adminHapusJenis` |
| `FR-SRT-03` | Admin dapat mengedit data pengajuan mahasiswa, menyimpan draft nomor/lampiran/nama Dekan, mengunggah scan TTD Dekan per fakultas, mencetak surat siap tanda tangan, dan mengunggah scan final bertanda tangan & cap. | `SuratPengantarController::adminUbahData`, `adminSimpanDraft`, `adminCetak`, `adminKirim` |

#### F. Chat Internal (`FR-CHAT`)
| ID | Kebutuhan | Implementasi |
|---|---|---|
| `FR-CHAT-01` | Chat 2-arah antar peran dengan daftar kontak kontekstual (Mahasiswa melihat Admin, Kaprodi prodinya, Pembimbing 1/2, serta pengirim pesan sebelumnya) dan auto-polling 4 detik. | `ChatController::index`, `pesan`, `kirim` |
| `FR-CHAT-02` | Mendukung pengiriman **teks**, **gambar** (dengan lightbox perbesaran), **file dokumen** (maks. 15 MB), dan **pesan suara** (rekam langsung via `MediaRecorder` di HTTPS atau fallback perekam/file audio di HTTP). | `ChatController::kirim`, `lampiran`, `chat/index.blade.php` |
| `FR-CHAT-03` | Menyediakan pratinjau foto profil lawan bicara di daftar kontak dan header chat, serta menjaga posisi scroll saat pengguna membaca pesan lama. | `resources/views/chat/index.blade.php` |

#### G. Administrasi Superadmin (`FR-SUP`)
| ID | Kebutuhan | Implementasi |
|---|---|---|
| `FR-SUP-01` | Superadmin mengelola **Daftar Ruangan** (tambah, ubah, hapus per kampus), **Pengaturan Email SMTP** (+ tes kirim email), **Daftar Mahasiswa**, dan **Akun Petugas & Dosen**. | `AdminController::ruangan*`, `pengaturan*`, `mahasiswa*`, `pengguna*` |
| `FR-SUP-02` | Superadmin dapat mengakses **semua akun pengguna** melalui tombol **Masuk** (impersonasi sesi aman) dan kembali dengan tombol **Kembali ke Superadmin**. | `AdminController::aksesAkun`, `AuthController::kembaliSuperadmin` |
| `FR-SUP-03` | Superadmin dapat memantau **lokasi & aktivitas terakhir pengguna** (waktu aktif, IP, perangkat, koordinat GPS jika diizinkan, serta tombol **Cek Lokasi IP**) melalui URL khusus `/admin/lokasi-pengguna`. | `TrackUserActivity`, `AdminController::lokasiPengguna`, `cekLokasiIp` |

### 2.2 Kebutuhan Non-Fungsional
1. **Keamanan & Privasi Berkas (`NFR-SEC`)**: Seluruh unggahan (berkas seminar, scan berita acara, pasca-seminar, surat pengantar, pedoman, TTD, foto profil, lampiran chat) disimpan di disk `local` (`storage/app/private`) dan divalidasi hak aksesnya pada setiap request unduh. Password SMTP dienkripsi dengan `Crypt::encryptString()`.
2. **Responsivitas Android & iPhone (`NFR-MOB`)**: Menggunakan `font-size: 16px` pada input mobile untuk mencegah auto-zoom Safari iOS, `100dvh` & `env(safe-area-inset-bottom)` pada chat mobile, popup notifikasi `position: fixed` di layar `≤ 640px`, dan scroll horizontal tabel melalui `.table-wrap`.
3. **Keterbatasan Protokol HTTP vs HTTPS (`NFR-DEP`)**: Fitur browser yang memerlukan *Secure Context* (`navigator.mediaDevices.getUserMedia` untuk open mic chat dan `navigator.geolocation` untuk GPS presisi) hanya aktif pada **HTTPS** atau `localhost`. Pada HTTP biasa, chat otomatis memakai fallback pilih/rekam file audio perangkat, sedangkan pelacakan lokasi tetap mencatat IP, waktu aktif, dan perangkat secara otomatis.

---

## BAB 3 — RANCANGAN BASIS DATA & ALUR SISTEM

### 3.1 Entity-Relationship Diagram (ERD)
```mermaid
erDiagram
    PRODIS ||--o{ DOSENS : memiliki
    PRODIS ||--o{ USERS : menaungi
    PRODIS ||--o{ PENDAFTARANS : memiliki
    PRODIS ||--o{ SURAT_PENGANTARS : memiliki
    PRODIS ||--o{ PEDOMANS : opsional

    DOSENS ||--o| USERS : akun_login
    DOSENS ||--o{ PENDAFTARANS : pembimbing_penguji

    USERS ||--o{ PENDAFTARANS : mendaftar
    USERS ||--o{ SURAT_PENGANTARS : mengajukan
    USERS ||--o{ DOKUMEN_PASCA_SEMINARS : mengunggah
    USERS ||--o{ PESANS : mengirim_menerima
    USERS ||--o{ PEDOMANS : mengunggah

    PENDAFTARANS ||--o{ DOKUMEN_PASCA_SEMINARS : memiliki

    USERS {
        bigint id PK
        string name
        string email UK
        string role
        string nim UK
        string no_hp
        bigint prodi_id FK
        bigint dosen_id FK
        string nidn
        string ttd_path
        string foto_path
        timestamp last_seen_at
        string last_ip
        string last_user_agent
        decimal last_lat
        decimal last_lng
        string last_location_label
    }

    PENDAFTARANS {
        bigint id PK
        bigint user_id FK
        bigint prodi_id FK
        string jenis
        string periode
        bigint dosen_pembimbing_id FK
        bigint dosen_pembimbing_2_id FK
        bigint ketua_penguji_id FK
        bigint dosen_penguji_id FK
        json berkas
        string status
        json ceklist
        date tanggal_ujian
        time jam_ujian
        time jam_selesai
        string ruang
        int dokumen_jadwal
        date tanggal_berita_acara
        string hasil_status
        string hasil_nilai
        decimal nilai_angka
        json berita_acara_files
    }

    DOKUMEN_PASCA_SEMINARS {
        bigint id PK
        bigint pendaftaran_id FK
        bigint user_id FK
        string peran_pengunggah
        string kategori
        string judul_dokumen
        text catatan
        string path
        string nama_file
    }

    SURAT_PENGANTARS {
        bigint id PK
        bigint user_id FK
        bigint prodi_id FK
        string jenis
        string periode
        string kepada
        string instansi
        text judul
        date tanggal_mulai
        date tanggal_selesai
        string status
        string nomor_surat
        string lampiran
        string file_surat
    }

    PESANS {
        bigint id PK
        bigint pengirim_id FK
        bigint penerima_id FK
        text isi
        string lampiran_path
        string lampiran_nama
        string lampiran_tipe
        timestamp dibaca_pada
    }
```

### 3.2 Kunci Konfigurasi Dinamis (`settings` table)
Tabel `settings` (`key` PK string, `value` longtext) menyimpan konfigurasi tanpa perlu mengubah skema database:

| Key | Format | Pengelola |
|---|---|---|
| `periode_aktif` | String (mis. `2026/2027 Ganjil`) | `AdminController::simpanPeriode` |
| `jenis_seminar` | JSON array objek `{nama, dua_pembimbing, berkas_unggah, berkas_fisik}` | `Setting::jenisSeminar()` |
| `jenis_surat` | JSON array objek `{kode, label, pakai_judul, pakai_tanggal}` | `Setting::jenisSurat()` |
| `ruangan` | JSON map `{ "Kampus A": [...], "Kampus B": [...] }` | `Setting::ruangan()` |
| `tanggal_penting` | JSON array objek `{tanggal, judul, keterangan, prodi_id}` | `Setting::tanggalPenting()` |
| `tanggal_cetak` / `tanggal_cetak_prodi_{id}` | String `YYYY-MM-DD` | `KaprodiController::simpanTanggalCetak` |
| `dekan_nama_{md5}`, `dekan_nidn_{md5}`, `dekan_ttd_{md5}` | String / Path file TTD per fakultas | `SuratPengantarController` |
| `mail_mailer`, `mail_host`, `mail_port`, `mail_scheme`, `mail_username`, `mail_password` (encrypted), `mail_from_*` | Konfigurasi SMTP dinamis | `AdminController::simpanPengaturan` |

### 3.3 Alur Status (State Machine)

#### A. Alur Seminar & Pasca-Seminar
```mermaid
flowchart LR
    A[Mahasiswa Daftar Seminar] --> B[status: menunggu]
    B -->|Admin Kembalikan| C[status: dikembalikan]
    C -->|Mahasiswa Perbaiki| B
    B -->|Admin Verifikasi| D[status: terverifikasi]
    D -->|Kaprodi Atur Draf| E[status: terverifikasi + tanggal_ujian terisi]
    E -->|Kaprodi Publish| F[status: terjadwal + dokumen_jadwal terisi]
    F -->|Pembimbing / Kaprodi| G[Berita Acara & Nilai]
    F -->|Kaprodi / Pembimbing / Penguji| H[Upload Lembar Perbaikan]
    F -->|Mahasiswa| I[Upload Kelengkapan Seminar]
```

#### B. Alur Surat Pengantar
```mermaid
flowchart LR
    S1[Mahasiswa Ajukan Surat] --> S2[status: menunggu]
    S2 -->|Admin Kembalikan| S3[status: dikembalikan]
    S3 -->|Mahasiswa Ubah & Kirim| S2
    S2 -->|Admin Simpan Draft / Cetak| S4[status: diproses]
    S4 -->|Admin Upload Scan Bertanda Tangan & Cap| S5[status: selesai]
    S2 -->|Admin Langsung Upload Scan| S5
    S5 -->|Mahasiswa| S6[Unduh Surat Final]
```

---

## BAB 4 — DESAIN ANTARMUKA (UI/UX), RUTE & KEAMANAN

### 4.1 Desain Antarmuka & Tata Letak
- **Layout Induk (`resources/views/layouts/app.blade.php`)**:
  - Header biru gradien (`header.top`) berisi logo & nama institusi, tombol **lonceng notifikasi** (`#notif-wrapper`), pill **profil pengguna** (avatar + nama + peran, dapat diklik menuju **Profil & Password**), dan tombol **Keluar**.
  - Shell 2 kolom (`.app-shell`: sidebar `230px` sticky di kiri + `main` di kanan pada desktop; bertumpuk 1 kolom dengan pill menu wrap di layar `≤ 768px`).
  - Banner impersonasi otomatis tampil di atas `<main>` saat `session('impersonator_id')` aktif.
- **Komponen UI Standar (`public/css/app.css`)**:
  - `.card`, `.grid2`, `.baris`, `.antara`, `.table-wrap`, `.badge` (`b-biru`, `b-hijau`, `b-kuning`, `b-merah`, `b-abu`), `.alert` (`ok`, `err`, `info`), dan `.tabs`.
  - Popup error validasi global (`#modal-error-popup`) otomatis muncul saat `$errors->any()`.
- **Ruang Chat (`resources/views/chat/index.blade.php`)**:
  - Desktop: grid 2 panel (`290px` daftar kontak + ruang pesan dengan `height: 74vh`).
  - Mobile (`≤ 768px`): tampilan bergantian 1 layar penuh (`.ada-room`) dengan tombol `← Kontak`, tinggi `100dvh`, dan input menempel di bawah aman dari toolbar Safari/Android.

### 4.2 Peta Rute Utama (`routes/web.php`)
| Grup Middleware | Prefix / Path | Controller |
|---|---|---|
| `guest` | `/masuk`, `/daftar-akun`, `/lupa-sandi`, `/atur-ulang-sandi/{token}` | `AuthController` |
| `auth` | `/keluar`, `/verifikasi-email*`, `/notifikasi/*`, `/akun/password`, `/akun/foto*`, `/akun/lokasi`, `/akun/kembali-superadmin` | `AuthController` / Closure |
| `auth`, `role:mahasiswa` | `/mahasiswa/email`, `/mahasiswa/password` | `MahasiswaController` |
| `auth`, `verified`, `role:mahasiswa` | `/mahasiswa`, `/mahasiswa/pendaftaran`, `/mahasiswa/cetak-jadwal`, `/mahasiswa/surat-pengantar*` | `MahasiswaController`, `SuratPengantarController` |
| `auth`, `verified`, `role:dosen,kaprodi` | `/dosen`, `/dosen/berita-acara/{pendaftaran}` | `DosenController` |
| `auth`, `verified`, `role:kaprodi` | `/kaprodi/*` (jadwal, finalkan, kunci, cetak, ttd, bimbingan, pedoman, dosen) | `KaprodiController` |
| `auth`, `verified`, `role:admin,superadmin` | `/admin`, `/admin/periode`, `/admin/jenis-seminar`, `/admin/pendaftaran/*`, `/admin/informasi*`, `/admin/surat-pengantar*`, `/admin/mahasiswa*`, `/admin/pengguna*`, `/admin/dosen/{dosen}`, `/cetak/checklist/{pendaftaran}` | `AdminController`, `SuratPengantarController` |
| `auth`, `verified`, `role:superadmin` | `/admin/ruangan*`, `/admin/pengaturan*`, `/admin/lokasi-pengguna*`, `/admin/akses-akun/{user}` | `AdminController` |
| `auth`, `verified` (Lintas Peran Terotorisasi) | `/chat*`, `/pasca-seminar*`, `/berkas/{pendaftaran}/{index}`, `/berita-acara/{pendaftaran}/scan/{index?}`, `/surat-pengantar/{surat}/unduh`, `/pedoman/{pedoman}/unduh` | `ChatController`, `DokumenPascaSeminarController`, dll. |

---

## BAB 5 — PANDUAN PENGEMBANGAN, PENGUJIAN & DEPLOYMENT

### 5.1 Menjalankan Pengujian Otomatis
Seluruh alur bisnis inti diuji dalam [AlurSeminarTest.php](file:///c:/laragon/www/Administrasi%20Seminar/sipsem/tests/Feature/AlurSeminarTest.php) menggunakan SQLite in-memory (`phpunit.xml`), `Storage::fake('local')`, dan `Notification::fake()`.

```powershell
php artisan test
```
Status terakhir saat dokumentasi ini dibuat: **41/41 test lulus (606 assertions)**.  
*Aturan wajib developer:* setiap perubahan fitur atau perbaikan bug harus disertai penambahan/pembaruan kasus uji di `tests/Feature/AlurSeminarTest.php` dan dipastikan lulus 100% sebelum `git push`.

### 5.2 Konvensi Pengembangan Fitur Baru (Traceability)
1. **Menambah Pengaturan Dinamis**: Gunakan pola helper pada `App\Models\Setting` (JSON terstruktur dengan fallback default) daripada menambah tabel baru untuk daftar referensi sederhana.
2. **Menambah Kolom / Tabel**: Buat file migrasi baru di `database/migrations/` (jangan mengedit migrasi lama yang sudah ter-deploy di server produksi). Pastikan migrasi aman dijalankan ulang (`php artisan migrate --force`).
3. **Menambah File Upload**: Selalu simpan ke disk `'local'` (`Storage::disk('local')`) dan buat endpoint unduh terotorisasi (cek `user_id`, `role`, `prodi_id`, atau relasi dosen terkait).
4. **Menambah Akses Role**: Gunakan middleware `role:...` di `routes/web.php` dan perbarui sidebar di `resources/views/layouts/app.blade.php` serta `User::homeRoute()`.

### 5.3 Deployment Produksi (Docker / Portainer)
- Container aplikasi menjalankan `php artisan migrate --force` dan cache config/route/view saat startup.
- Akun default yang dibuat saat migrasi/seed awal:
  - `superadmin@uss.ac.id` (role `superadmin`, password dari env `SIPSEM_SUPERADMIN_PASSWORD` -> `SIPSEM_ADMIN_PASSWORD` -> `Superadmin@2026!`)
  - `admin@uss.ac.id` (role `admin`, password dari env `SIPSEM_ADMIN_PASSWORD`)
  - Akun Kaprodi per prodi (`kaprodi@uss.ac.id`, `kaprodi.manajemen@uss.ac.id`, dll., password dari env `SIPSEM_KAPRODI_PASSWORD`)
- **Jika mengaktifkan HTTPS di belakang Reverse Proxy (Nginx Proxy Manager / Cloudflare Tunnel):**
  1. Set `APP_URL=https://domain-anda` di environment Portainer.
  2. Tambahkan `$middleware->trustProxies(at: '*');` di `bootstrap/app.php` agar signed URL (seperti verifikasi email) dan asset mengenali protokol `https`.

### 5.4 Log Evolusi Fitur Utama (Traceability Ringkas)
| Commit | Ringkasan Fitur |
|---|---|
| `c88160d` | Penambahan fitur Chat internal ala Gojek (polling 4 detik, unread badge) |
| `6adbeb0` | Dokumen Pasca-Seminar (`dokumen_pasca_seminars`: Lembar Perbaikan & Kelengkapan Mahasiswa) |
| `5506f07` / `127d747` / `adc3eb9` | Perbaikan chat mahasiswa-kaprodi, layout grid responsif, scroll stabil, & Ubah Password Mahasiswa |
| `3be1d88` | Menu Ubah Password untuk Pembimbing/Dosen, Kaprodi, dan Admin |
| `dddd008` / `1656de2` | Update Foto Profil (Mahasiswa, Dosen, Kaprodi, Admin) + Editor Zoom (+/-) & Crop Canvas |
| `f04b18a` | Pengelompokan & filter berdasarkan Jenis Seminar di Penjadwalan Kaprodi |
| `f501719` / `da46ef7` | Lihat Foto Profil modal di Chat + Upload Gambar, File, & Kirim Pesan Suara |
| `dc896ad` | Perapian menyeluruh tampilan responsif Android & iPhone (`100dvh`, `16px` input, header mobile) |
| `b866b2c` / `9e9b4ac` | Pengelolaan dinamis **Jenis Surat** & **Jenis Pendaftaran Seminar** oleh Admin (CRUD) |
| `3858aa9` / `b55be3a` / `401c36a` / `b192592` / `7163afd` | Peran **Superadmin**, pelacakan lokasi pengguna (`/admin/lokasi-pengguna`), **Masuk ke Semua Akun** (impersonasi), serta pemisahan & pengembalian menu Daftar Mahasiswa dan Akun Petugas & Dosen ke Admin |
