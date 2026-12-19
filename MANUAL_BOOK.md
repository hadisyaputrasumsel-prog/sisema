# Manual Book — SISEMA (Sistem Seminar Mahasiswa)

**Universitas Sumatera Selatan**  
Panduan penggunaan resmi untuk seluruh peran pengguna: **Mahasiswa**, **Admin (Verifikator)**, **Ketua Program Studi (Kaprodi)**, dan **Dosen (Pembimbing / Penguji)**.

---

## 1. Gambaran Umum & Alur Sistem

SISEMA mengelola pendaftaran, verifikasi berkas, penjadwalan ujian, pengisian berita acara, hingga pencetakan jadwal untuk 4 jenis seminar:
1. **KKL**
2. **Magang**
3. **Proposal Skripsi** *(mendukung Pembimbing 1 & Pembimbing 2)*
4. **Skripsi** *(mendukung Pembimbing 1 & Pembimbing 2)*

### Alur Status Pendaftaran
1. **Menunggu verifikasi** — Mahasiswa telah mengirim formulir pendaftaran.
2. **Dikembalikan** — Berkas belum lengkap; mahasiswa memperbaiki isian/berkas sesuai catatan admin lalu mengirim ulang.
3. **Terverifikasi, menunggu jadwal** — Berkas dinyatakan lengkap oleh Admin dan diteruskan ke Kaprodi untuk dijadwalkan.
4. **Terjadwal (Dokumen Final)** — Jadwal telah dipublish oleh Kaprodi sebagai dokumen final permanen (`Dokumen #1`, `#2`, dst.) dan tampil ke Mahasiswa, Dosen Pembimbing, Dosen Penguji, serta Admin.

### Fitur Umum Setiap Akun
- **Notifikasi Lonceng** *(pojok kanan atas header)*: Menampilkan notifikasi terbaru beserta jumlah yang belum dibaca. Klik salah satu notifikasi untuk langsung membuka halaman terkait dan menandainya terbaca, atau klik **Tandai dibaca** untuk menandai semuanya.
- **Pop-up Peringatan**: Bila terjadi kesalahan pengisian atau jadwal bentrok, sistem menampilkan pop-up peringatan di tengah layar (tekan **Mengerti**, klik area luar, atau `Esc` untuk menutup).

---

## 2. Panduan Mahasiswa

### 2.1 Registrasi & Verifikasi Email
1. Buka halaman **Daftar Akun** (`/daftar-akun`).
2. Isi **Nama**, **NIM**, **Nomor WhatsApp**, **Program Studi**, **Email**, dan **Kata Sandi** (minimal 8 karakter).
3. Setelah mendaftar, sistem mengirim tautan verifikasi ke email Anda. Klik tautan tersebut untuk mengaktifkan akses ke menu mahasiswa.
   - Jika email belum diterima, klik tombol kirim ulang verifikasi pada halaman pemberitahuan, atau hubungi Admin untuk verifikasi manual.

### 2.2 Ubah Email Akun
1. Buka **Menu Mahasiswa → Ubah Email** (`/mahasiswa/email`).
2. Masukkan **Email baru** dan **Kata sandi saat ini**, lalu klik **Simpan & Kirim Verifikasi**.
3. Status verifikasi akan direset dan tautan verifikasi baru dikirim ke email baru Anda.

### 2.3 Informasi Tanggal Penting & Pedoman Seminar
Pada halaman **Pendaftaran Seminar** (`/mahasiswa`):
- **Informasi & Tanggal Penting**: Menampilkan pengumuman tanggal penting khusus Program Studi Anda (atau pengumuman umum).
- **Pedoman & Panduan Seminar**: Klik **Download** untuk mengunduh file pedoman/panduan yang diunggah oleh Kaprodi Program Studi Anda.

### 2.4 Pendaftaran Seminar & Unggah Berkas
1. Isi formulir pendaftaran seminar pada kartu **Formulir Pendaftaran Seminar**:
   - **Program Studi** otomatis sesuai akun pendaftaran.
   - Pilih **Jenis** (`KKL`, `Magang`, `Proposal Skripsi`, atau `Skripsi`).
   - Pilih **Dosen Pembimbing** (sesuai Program Studi; untuk `Proposal Skripsi` dan `Skripsi` tersedia **Dosen Pembimbing 1** dan **Dosen Pembimbing 2**).
   - Isi **Judul laporan** dan unggah **Dokumen Persyaratan** (PDF/JPG/PNG, maks. 5 MB per file) sesuai jenis seminar yang dipilih.
2. Klik **Kirim pendaftaran**.
3. Jika status **Dikembalikan**, baca catatan Admin di kartu status, perbaiki berkas/data pada formulir, lalu klik **Simpan & kirim ulang**.
4. Mahasiswa yang sudah **Terjadwal** pada satu jenis/periode dapat mendaftar jenis seminar berikutnya melalui formulir **Daftar Seminar Baru** di halaman yang sama.

### 2.5 Jadwal Final, Cetak Jadwal & Hasil Ujian
- Setelah Kaprodi mem-publish jadwal final yang mencantumkan nama Anda:
  - Kartu status menampilkan **Hari/Tanggal**, **Waktu**, **Ruang**, **Ketua Penguji**, dan **Dosen Penguji**.
  - Menu **Cetak Jadwal** muncul di sidebar **Menu Mahasiswa** (`/mahasiswa/cetak-jadwal`) untuk mencetak dokumen jadwal resmi (format A4 Landscape lengkap dengan tanggal dan tanda tangan Kaprodi).
- Setelah ujian selesai dan Berita Acara diisi oleh Pembimbing/Kaprodi, kartu status menampilkan **Hasil Ujian**, **Nilai**, dan tombol unduh scan Berita Acara.

---

## 3. Panduan Admin (Verifikator)

### 3.1 Konfigurasi Periode Aktif & Verifikasi Berkas (`/admin`)
- **Konfigurasi Periode Aktif**: Pilih periode aktif (misal `2026/2027 Ganjil`) lalu klik **Simpan periode**. Semua pendaftaran baru otomatis tercatat pada periode ini.
- **Verifikasi Berkas Pendaftaran**:
  - Gunakan filter **Semua prodi**, **Semua jenis**, **Semua periode**, pencarian **Nama / NIM**, serta tab status (**Menunggu**, **Dikembalikan**, **Terverifikasi**, **Terjadwal**, **Semua**).
  - Pada tab **Terjadwal**, tersedia filter tambahan: **Semua**, **Sudah Berita Acara**, dan **Belum Berita Acara**.
  - Klik **Checklist / Lihat** untuk memeriksa berkas unggahan mahasiswa:
    - Centang seluruh item checklist jika lengkap, lalu klik **Verifikasi & teruskan ke Kaprodi** (mengirim notifikasi ke Mahasiswa & Kaprodi).
    - Jika kurang lengkap, isi **Catatan untuk mahasiswa** lalu klik **Kembalikan ke mahasiswa**.
  - Klik **Cetak formulir** untuk mencetak lembar checklist pendaftaran.

### 3.2 Daftar Mahasiswa (`/admin/mahasiswa`)
- Menampilkan seluruh akun mahasiswa dengan filter **Prodi**, **Jenis**, **Periode**, dan pencarian **Nama / NIM / Email**.
- Fitur yang tersedia per mahasiswa:
  - **Verifikasi email**: Verifikasi email mahasiswa secara manual jika diperlukan.
  - **Chat WA**: Membuka WhatsApp mahasiswa secara langsung.
  - **Lihat berkas**: Membuka detail pendaftaran/verifikasi mahasiswa (setelah verifikasi atau pengembalian, sistem otomatis kembali ke halaman Daftar Mahasiswa).

### 3.3 Tanggal Penting (`/admin/informasi`)
- Tambah atau hapus jadwal/informasi tanggal penting, baik untuk **Semua prodi** maupun khusus **Program Studi** tertentu.

### 3.4 Daftar Ruangan (`/admin/ruangan`)
- Mengelola daftar ruangan ujian yang tampil pada form penjadwalan Kaprodi.
- Tersedia filter per kampus, tombol **+ Tambah Ruangan** di bagian atas (maupun form di bawah), tombol **Ubah** (mengubah kampus/nama ruangan sekaligus menyinkronkan jadwal yang sudah ada), dan tombol **Hapus**.

### 3.5 Akun Petugas & Dosen (`/admin/pengguna`)
- **Tabel Akun Admin, Kaprodi & Dosen**: Filter berdasarkan peran atau prodi, tambah akun baru, ubah data/kata sandi, atau hapus akun.
- **Daftar Seluruh Dosen**: Menampilkan seluruh master data dosen (terfilter sesuai prodi yang dipilih) beserta status aktif, status akun login, tombol **Buat Akun** (mengisi form tambah akun otomatis), dan tombol **Hapus** *(dosen yang masih tercatat pada data pendaftaran seminar tidak dapat dihapus)*.

### 3.6 Pengaturan Email & SMTP (`/admin/pengaturan`)
- Mengatur mode pengiriman email (`log` atau `smtp`), host, port, enkripsi (`tls`/`ssl`), username, App Password (disimpan terenkripsi), alamat & nama pengirim, serta tombol **Tes Kirim Email**.

---

## 4. Panduan Ketua Program Studi (Kaprodi)

### 4.1 Penjadwalan Ujian Seminar (`/kaprodi`)
- **Filter & Pengurutan (Sort By)**:
  - Filter periode di pojok kanan atas.
  - Klik judul kolom pada tabel (`Mahasiswa`, `Jenis & Judul`, `Pembimbing`, `Draf Jadwal · Ruang`, `Jadwal · Ruang`, `Penguji`, `Berita Acara`) untuk mengurutkan naik (`↑`) atau turun (`↓`).
- **Tab Perlu dijadwalkan**:
  1. Klik **Atur jadwal / Ubah draf** pada baris mahasiswa.
  2. Pilih **Dosen Penguji** *(otomatis mengecualikan pembimbing)*, **Ruang** *(dari Daftar Ruangan atau ketik manual)*, **Tanggal** *(otomatis terisi tanggal jadwal terakhir yang diatur)*, **Jam mulai**, dan **Jam selesai**.
  3. Klik **Simpan draf**. Sistem otomatis menolak dan menampilkan pop-up jika terjadi bentrok ruangan atau penguji pada tanggal & jam yang sama.
  4. Klik **Cetak draf** untuk mencetak pratinjau draf jadwal (`DRAF JADWAL UJIAN SEMINAR`).
  5. Centang mahasiswa yang siap dipublish (atau gunakan centang pilih semua di header), lalu klik **Publish (`jumlah`)**.
  6. Pada pop-up konfirmasi, pilih:
     - **Kirim notifikasi ke email mahasiswa, dosen pembimbing, dosen penguji & admin**, atau
     - **Publish tanpa mengirim email**.
  7. Jadwal yang dipublish otomatis menjadi **Dokumen Final Permanen** (`Dokumen #1`, `#2`, dst.) dan langsung tampil ke Mahasiswa (yang namanya tercantum), Dosen Pembimbing/Penguji, dan Admin. Jadwal susulan berikutnya—meskipun pada hari dan tanggal yang sama—otomatis membentuk **Dokumen baru** yang terpisah.
- **Tab Sudah terjadwal**:
  - Menampilkan seluruh jadwal final (`Terkunci (Final)`), filter **Sudah/Belum Berita Acara**, serta tombol **Isi Berita Acara** / **Ubah** apabila pembimbing belum mengisi berita acara.

### 4.2 Tanda Tangan & Cetak Rekap Jadwal
- Klik **Upload TTD / TTD (Sudah diunggah)** untuk mengunggah, melihat, mengganti, atau menghapus scan tanda tangan Kaprodi (PNG/JPG/WEBP maks. 2 MB).
- Atur **Tanggal TTD** (tersimpan otomatis per prodi dan ikut tampil di cetak jadwal mahasiswa).
- Jika sudah ada beberapa dokumen final, pilih **Dokumen #1, #2, ...** pada dropdown lalu klik **Cetak rekap jadwal** (format A4 Landscape).

### 4.3 Menu Kaprodi Lainnya
- **Bimbingan Dosen** (`/kaprodi/bimbingan`): Memantau seluruh mahasiswa bimbingan dari seluruh dosen pembimbing di Program Studi.
- **Pedoman Seminar** (`/kaprodi/pedoman`): Mengunggah file pedoman/panduan seminar (PDF/Word/Excel/PPT/ZIP maks. 20 MB) beserta judul dan keterangan agar dapat diunduh mahasiswa prodi terkait.
- **Data Dosen** (`/kaprodi/dosen`): Menambah dosen baru dan mengaktifkan/menonaktifkan status dosen pada Program Studi.
- **Menu Pembimbing**: Jika Kaprodi juga terdaftar sebagai dosen, tersedia menu **Mahasiswa Bimbingan** dan **Jadwal Menguji**.

---

## 5. Panduan Dosen (Pembimbing & Penguji)

### 5.1 Mahasiswa Bimbingan & Jadwal Menguji (`/dosen`)
- **Mahasiswa Bimbingan**: Menampilkan seluruh mahasiswa yang dibimbing (sebagai Pembimbing, Pembimbing 1, atau Pembimbing 2), kontak WhatsApp, berkas unggahan, serta jadwal ujian final (setelah dipublish Kaprodi).
- **Jadwal Menguji**: Menampilkan daftar jadwal ujian seminar final di mana Anda bertugas sebagai **Ketua Penguji** atau **Penguji**, lengkap dengan tombol buka berkas mahasiswa.

### 5.2 Input Berita Acara Hasil Ujian (`/dosen/berita-acara/{id}`)
1. Klik **Input Berita Acara** (atau **Ubah**) pada mahasiswa terkait.
2. Isi **Tanggal Berita Acara**, **Judul Laporan** *(dapat diperbarui bila ada revisi)*, **Pilihan Dinyatakan** (`Lulus tanpa syarat`, `Lulus dengan syarat: Perbaikan laporan`, `Lulus dengan syarat: Ditunda hasilnya`, atau `Tidak lulus`), **Nilai Huruf** (`A`–`E`), dan **Nilai Angka** (opsional).
3. Unggah satu atau lebih file scan Berita Acara / Lembar Penilaian beserta **Keterangan file** masing-masing (gunakan **+ Tambah file scan** untuk menambah lampiran).
4. Klik **Simpan Berita Acara**. Hasil ujian otomatis tampil ke Mahasiswa, Kaprodi, dan Admin.
