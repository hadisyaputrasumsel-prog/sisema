<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DokumenPascaSeminarController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\KaprodiController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\SuratPengantarController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route(auth()->user()->homeRoute())
    : redirect()->route('login'));

// ---------- Tamu ----------
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar-akun', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar-akun', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/lupa-sandi', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-sandi', [AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/atur-ulang-sandi/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/atur-ulang-sandi', [AuthController::class, 'reset'])->name('password.update');
});

// ---------- Login ----------
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/verifikasi-email', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/verifikasi-email/{id}/{hash}', [AuthController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/verifikasi-email/kirim-ulang', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('verification.send');
    Route::get('/notifikasi/{id}/buka', function (\Illuminate\Http\Request $request, string $id) {
        $notif = $request->user()->notifications()->findOrFail($id);
        $notif->markAsRead();

        return redirect($notif->data['url'] ?? url('/'));
    })->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', function (\Illuminate\Http\Request $request) {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    })->name('notifikasi.baca_semua');
    Route::get('/akun/password', [AuthController::class, 'showPassword'])->name('akun.password');
    Route::post('/akun/password', [AuthController::class, 'updatePassword'])->name('akun.password.simpan');
    Route::get('/akun/foto/{user}', [AuthController::class, 'foto'])->name('akun.foto');
    Route::post('/akun/foto', [AuthController::class, 'simpanFoto'])->name('akun.foto.simpan');
    Route::delete('/akun/foto', [AuthController::class, 'hapusFoto'])->name('akun.foto.hapus');
    Route::post('/akun/kembali-superadmin', [AuthController::class, 'kembaliSuperadmin'])->name('akun.kembali_superadmin');
});

Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/email', [MahasiswaController::class, 'email'])->name('email');
    Route::post('/email', [MahasiswaController::class, 'simpanEmail'])->name('email.simpan');
    Route::get('/password', [MahasiswaController::class, 'password'])->name('password');
    Route::post('/password', [MahasiswaController::class, 'simpanPassword'])->name('password.simpan');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/', [MahasiswaController::class, 'index'])->name('index');
        Route::post('/pendaftaran', [MahasiswaController::class, 'simpan'])->name('simpan');
        Route::get('/cetak-jadwal', [MahasiswaController::class, 'cetakJadwal'])->name('cetak.jadwal');
        Route::get('/surat-pengantar', [SuratPengantarController::class, 'mahasiswaIndex'])->name('surat.index');
        Route::post('/surat-pengantar', [SuratPengantarController::class, 'mahasiswaSimpan'])->name('surat.simpan');
    });

    Route::middleware('role:dosen,kaprodi')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/', [DosenController::class, 'index'])->name('index');
        Route::get('/berita-acara/{pendaftaran}', [DosenController::class, 'beritaAcara'])->name('berita_acara');
        Route::post('/berita-acara/{pendaftaran}', [DosenController::class, 'simpanBeritaAcara'])->name('berita_acara.simpan');
    });

    Route::middleware('role:admin,superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pendaftaran/{pendaftaran}', [AdminController::class, 'show'])->name('show');
        Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('pengguna');
        Route::post('/pengguna', [AdminController::class, 'tambahPengguna'])->name('pengguna.tambah');
        Route::patch('/pengguna/{user}', [AdminController::class, 'ubahPengguna'])->name('pengguna.ubah');
        Route::delete('/pengguna/{user}', [AdminController::class, 'hapusPengguna'])->name('pengguna.hapus');
        Route::delete('/dosen/{dosen}', [AdminController::class, 'hapusDosen'])->name('dosen.hapus');
        Route::get('/mahasiswa', [AdminController::class, 'mahasiswa'])->name('mahasiswa');
        Route::post('/mahasiswa/{user}/verifikasi-email', [AdminController::class, 'verifikasiEmailMahasiswa'])->name('mahasiswa.verifikasi');
        Route::delete('/mahasiswa/{user}', [AdminController::class, 'hapusMahasiswa'])->name('mahasiswa.hapus');
    });

    Route::middleware('role:superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/ruangan', [AdminController::class, 'ruangan'])->name('ruangan');
        Route::post('/ruangan', [AdminController::class, 'tambahRuangan'])->name('ruangan.tambah');
        Route::patch('/ruangan', [AdminController::class, 'ubahRuangan'])->name('ruangan.ubah');
        Route::delete('/ruangan', [AdminController::class, 'hapusRuangan'])->name('ruangan.hapus');
        Route::get('/pengaturan', [AdminController::class, 'pengaturan'])->name('pengaturan');
        Route::post('/pengaturan', [AdminController::class, 'simpanPengaturan'])->name('pengaturan.simpan');
        Route::post('/pengaturan/tes-email', [AdminController::class, 'tesEmail'])->name('pengaturan.tes');
        Route::post('/pengaturan/wa', [AdminController::class, 'simpanWa'])->name('pengaturan.wa.simpan');
        Route::post('/pengaturan/tes-wa', [AdminController::class, 'tesWa'])->name('pengaturan.wa.tes');
        Route::post('/akses-akun/{user}', [AdminController::class, 'aksesAkun'])->name('akses_akun');
    });

    Route::middleware('role:admin,superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/export-seminar', [AdminController::class, 'exportSeminar'])->name('export_seminar');
        Route::get('/audit-log', [AdminController::class, 'auditLog'])->name('audit_log');
        Route::post('/periode', [AdminController::class, 'simpanPeriode'])->name('periode.simpan');
        Route::post('/jenis-seminar', [AdminController::class, 'tambahJenisSeminar'])->name('jenis_seminar.tambah');
        Route::patch('/jenis-seminar', [AdminController::class, 'ubahJenisSeminar'])->name('jenis_seminar.ubah');
        Route::delete('/jenis-seminar', [AdminController::class, 'hapusJenisSeminar'])->name('jenis_seminar.hapus');
        Route::post('/pendaftaran/{pendaftaran}/verifikasi', [AdminController::class, 'verifikasi'])->name('verifikasi');
        Route::post('/pendaftaran/{pendaftaran}/kembalikan', [AdminController::class, 'kembalikan'])->name('kembalikan');
        Route::get('/informasi', [AdminController::class, 'informasi'])->name('informasi');
        Route::post('/informasi', [AdminController::class, 'tambahInformasi'])->name('informasi.tambah');
        Route::delete('/informasi/{index}', [AdminController::class, 'hapusInformasi'])->whereNumber('index')->name('informasi.hapus');
        Route::get('/surat-pengantar', [SuratPengantarController::class, 'adminIndex'])->name('surat.index');
        Route::post('/surat-pengantar/jenis', [SuratPengantarController::class, 'adminTambahJenis'])->name('surat.jenis.tambah');
        Route::patch('/surat-pengantar/jenis', [SuratPengantarController::class, 'adminUbahJenis'])->name('surat.jenis.ubah');
        Route::delete('/surat-pengantar/jenis', [SuratPengantarController::class, 'adminHapusJenis'])->name('surat.jenis.hapus');
        Route::get('/surat-pengantar/ttd-dekan/{fakultasKey}', [SuratPengantarController::class, 'lihatTtdDekan'])->name('surat.ttd.lihat');
        Route::post('/surat-pengantar/ttd-dekan', [SuratPengantarController::class, 'simpanTtdDekan'])->name('surat.ttd.simpan');
        Route::delete('/surat-pengantar/ttd-dekan', [SuratPengantarController::class, 'hapusTtdDekan'])->name('surat.ttd.hapus');
        Route::get('/surat-pengantar/{surat}', [SuratPengantarController::class, 'adminShow'])->name('surat.show');
        Route::get('/surat-pengantar/{surat}/cetak', [SuratPengantarController::class, 'adminCetak'])->name('surat.cetak');
        Route::post('/surat-pengantar/{surat}/simpan-draft', [SuratPengantarController::class, 'adminSimpanDraft'])->name('surat.draft');
        Route::post('/surat-pengantar/{surat}/ubah-data', [SuratPengantarController::class, 'adminUbahData'])->name('surat.ubah_data');
        Route::post('/surat-pengantar/{surat}/kirim', [SuratPengantarController::class, 'adminKirim'])->name('surat.kirim');
        Route::post('/surat-pengantar/{surat}/kembalikan', [SuratPengantarController::class, 'adminKembalikan'])->name('surat.kembalikan');
    });

    // Unduh surat pengantar bertanda tangan & cap Dekan
    Route::get('/surat-pengantar/{surat}/unduh', [SuratPengantarController::class, 'unduh'])->name('surat.unduh');

    // Chat antar akun (Mahasiswa, Dosen, Kaprodi, Admin)
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/lampiran/{pesan}', [ChatController::class, 'lampiran'])->name('chat.lampiran');
    Route::get('/chat/{lawan}/pesan', [ChatController::class, 'pesan'])->name('chat.pesan');
    Route::post('/chat/{lawan}', [ChatController::class, 'kirim'])->name('chat.kirim');

    // Dokumen checklist hanya bisa dicetak oleh admin / superadmin
    Route::get('/cetak/checklist/{pendaftaran}', [AdminController::class, 'cetak'])->middleware('role:admin,superadmin')->name('cetak.checklist');
    // Cetak draf Berita Acara & Lembar Penilaian oleh admin, kaprodi, atau dosen terkait
    Route::get('/cetak/berita-acara/{pendaftaran}', [DosenController::class, 'cetakBeritaAcara'])->name('cetak.berita_acara');
    // Berkas unggahan mahasiswa bisa dilihat oleh pemilik, admin, dan kaprodi
    Route::get('/berkas/{pendaftaran}/{index}', [MahasiswaController::class, 'berkas'])->whereNumber('index')->name('berkas.lihat');
    // Scan berita acara bisa dilihat oleh pemilik, admin, kaprodi, dan dosen terkait
    Route::get('/berita-acara/{pendaftaran}/scan/{index?}', [DosenController::class, 'scanBeritaAcara'])->whereNumber('index')->name('berita_acara.scan');
    // Dokumen pasca-seminar (lembar perbaikan dari kaprodi/pembimbing & kelengkapan mahasiswa)
    Route::get('/pasca-seminar/{pendaftaran}', [DokumenPascaSeminarController::class, 'index'])->name('pasca_seminar.index');
    Route::post('/pasca-seminar/{pendaftaran}', [DokumenPascaSeminarController::class, 'simpan'])->name('pasca_seminar.simpan');
    Route::get('/pasca-seminar/file/{dokumen}', [DokumenPascaSeminarController::class, 'unduh'])->name('pasca_seminar.unduh');
    Route::delete('/pasca-seminar/file/{dokumen}', [DokumenPascaSeminarController::class, 'hapus'])->name('pasca_seminar.hapus');
    // Unduh pedoman seminar oleh mahasiswa, kaprodi, admin, dan dosen
    Route::get('/pedoman/{pedoman}/unduh', [KaprodiController::class, 'unduhPedoman'])->name('pedoman.unduh');

    Route::middleware('role:kaprodi')->prefix('kaprodi')->name('kaprodi.')->group(function () {
        Route::get('/', [KaprodiController::class, 'index'])->name('index');
        Route::get('/jadwal/{pendaftaran}', [KaprodiController::class, 'edit'])->name('jadwal');
        Route::post('/jadwal/{pendaftaran}', [KaprodiController::class, 'simpan'])->name('jadwal.simpan');
        Route::delete('/jadwal/{pendaftaran}', [KaprodiController::class, 'hapusJadwal'])->name('jadwal.hapus');
        Route::post('/jadwal/{pendaftaran}/finalkan', [KaprodiController::class, 'finalkan'])->name('jadwal.finalkan');
        Route::post('/jadwal/{pendaftaran}/tarik', [KaprodiController::class, 'tarik'])->name('jadwal.tarik');
        Route::post('/finalkan-semua', [KaprodiController::class, 'finalkanSemua'])->name('jadwal.finalkan_semua');
        Route::post('/kunci-jadwal', [KaprodiController::class, 'kunciJadwal'])->name('jadwal.kunci');
        Route::post('/tarik-jadwal', [KaprodiController::class, 'tarikSemua'])->name('jadwal.tarik_semua');
        Route::get('/cetak-jadwal', [KaprodiController::class, 'cetakJadwal'])->name('cetak.jadwal');
        Route::get('/export-seminar', [KaprodiController::class, 'exportSeminar'])->name('export_seminar');
        Route::post('/tanggal-cetak', [KaprodiController::class, 'simpanTanggalCetak'])->name('tanggal_cetak');
        Route::get('/ttd', [KaprodiController::class, 'lihatTtd'])->name('ttd.lihat');
        Route::post('/ttd', [KaprodiController::class, 'simpanTtd'])->name('ttd.simpan');
        Route::delete('/ttd', [KaprodiController::class, 'hapusTtd'])->name('ttd.hapus');
        Route::get('/bimbingan', [KaprodiController::class, 'bimbingan'])->name('bimbingan');
        Route::get('/bimbingan/export', [KaprodiController::class, 'exportBimbingan'])->name('bimbingan.export');
        Route::get('/pedoman', [KaprodiController::class, 'pedoman'])->name('pedoman');
        Route::post('/pedoman', [KaprodiController::class, 'tambahPedoman'])->name('pedoman.tambah');
        Route::delete('/pedoman/{pedoman}', [KaprodiController::class, 'hapusPedoman'])->name('pedoman.hapus');
        Route::get('/dosen', [KaprodiController::class, 'dosen'])->name('dosen');
        Route::post('/dosen', [KaprodiController::class, 'tambahDosen'])->name('dosen.tambah');
        Route::patch('/dosen/{dosen}', [KaprodiController::class, 'toggleDosen'])->name('dosen.toggle');
    });
});
