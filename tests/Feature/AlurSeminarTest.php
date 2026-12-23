<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Pedoman;
use App\Models\Pendaftaran;
use App\Models\Prodi;
use App\Models\SuratPengantar;
use App\Models\User;
use App\Notifications\NotifikasiPetugas;
use App\Notifications\NotifikasiSuratPengantar;
use App\Notifications\StatusPendaftaran;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AlurSeminarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Notification::fake();
    }

    private function dataForm(array $ubah = []): array
    {
        return $ubah + [
            'nama' => 'Muhammad Mufli', 'nim' => '24552010039P', 'prodi_id' => Prodi::where('nama', 'Ilmu Komputer (S1)')->first()->id, 'semester' => 7,
            'jenis' => 'KKL', 'no_hp' => '0812', 'dosen_pembimbing_id' => Dosen::first()->id, 'judul' => 'Analisis Arsip Digital',
        ];
    }

    public function test_alur_lengkap_registrasi_sampai_terjadwal(): void
    {
        // 1. Registrasi -> email verifikasi terkirim
        $this->post('/daftar-akun', [
            'name' => 'Muhammad Mufli', 'nim' => '24552010039P', 'prodi_id' => Prodi::where('nama', 'Ilmu Komputer (S1)')->first()->id,
            'email' => 'mufli@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $mhs = User::where('email', 'mufli@example.com')->first();
        Notification::assertSentTo($mhs, VerifyEmail::class);

        // Belum verifikasi -> tidak bisa ke formulir
        $this->get('/mahasiswa')->assertRedirect(route('verification.notice'));

        // 2. Klik link verifikasi
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $mhs->id, 'hash' => sha1($mhs->email)]);
        $this->get($url)->assertRedirect(route('mahasiswa.index'));
        $mhs = $mhs->fresh();
        $this->assertTrue($mhs->hasVerifiedEmail());

        // 3. Isi formulir -> notif ke admin
        $admin = User::where('role', 'admin')->first();
        $this->get('/mahasiswa')->assertOk()->assertSee('Formulir Pendaftaran');
        $this->post('/mahasiswa/pendaftaran', $this->dataForm())->assertRedirect(route('mahasiswa.index'));
        $p = Pendaftaran::first();
        $this->assertSame('menunggu', $p->status);
        Notification::assertSentTo($admin, NotifikasiPetugas::class, fn ($n) => $n->event === 'daftar_baru');

        // Mahasiswa tidak boleh ke halaman admin
        $this->get('/admin')->assertForbidden();

        // 4. Admin: cetak formulir saat menunggu bisa, verifikasi tanpa centang semua -> gagal
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Muhammad Mufli');
        $this->get("/cetak/checklist/{$p->id}")->assertOk()->assertSee('Formulir Pendaftaran Seminar');
        $this->post("/admin/pendaftaran/{$p->id}/verifikasi", ['ceklist' => [0 => 1, 1 => 1]])->assertSessionHasErrors();

        // Kembalikan dengan catatan
        $this->post("/admin/pendaftaran/{$p->id}/kembalikan", ['ceklist' => [0 => 1], 'catatan' => 'Lembar penilaian A2 belum ada'])->assertRedirect();
        $this->assertSame('dikembalikan', $p->fresh()->status);
        Notification::assertSentTo($mhs, StatusPendaftaran::class);

        // Mahasiswa kirim ulang
        $this->actingAs($mhs)->get('/mahasiswa')->assertSee('Lembar penilaian A2 belum ada');
        $this->post('/mahasiswa/pendaftaran', $this->dataForm(['judul' => 'Judul revisi']))->assertRedirect();
        $this->assertSame('menunggu', $p->fresh()->status);

        // Admin verifikasi lengkap & cetak -> notif ke kaprodi prodi terkait
        $kaprodi = User::where('role', 'kaprodi')->first();
        $this->actingAs($admin)->post("/admin/pendaftaran/{$p->id}/verifikasi", ['ceklist' => [1, 1, 1, 1]])->assertRedirect();
        $this->assertSame('terverifikasi', $p->fresh()->status);
        Notification::assertSentTo($kaprodi, NotifikasiPetugas::class, fn ($n) => $n->event === 'siap_jadwal');
        $this->get("/cetak/checklist/{$p->id}")->assertOk()->assertSee('Formulir Pendaftaran Seminar')->assertSee('Heru');

        // Mahasiswa tidak bisa ubah lagi
        $this->actingAs($mhs)->post('/mahasiswa/pendaftaran', $this->dataForm())->assertForbidden();

        // 5. Kaprodi atur jadwal
        $kaprodi = User::where('role', 'kaprodi')->first();
        $penguji = Dosen::create(['nama' => 'Rina Kartika, M.T.', 'prodi_id' => $kaprodi->prodi_id]);
        $this->actingAs($kaprodi)->get('/kaprodi')->assertOk()->assertSee('Muhammad Mufli');

        // Penguji = pembimbing ditolak
        $this->post("/kaprodi/jadwal/{$p->id}", ['dosen_penguji_id' => $p->dosen_pembimbing_id, 'tanggal_ujian' => '2026-12-21', 'jam_ujian' => '09:00', 'ruang' => 'Lab 2'])
            ->assertSessionHasErrors('dosen_penguji_id');

        // Simpan sebagai draf dulu -> belum final, belum notif ke mahasiswa & admin
        $this->post("/kaprodi/jadwal/{$p->id}", ['dosen_penguji_id' => $penguji->id, 'tanggal_ujian' => '2026-12-21', 'jam_ujian' => '09:00', 'ruang' => 'Lab 2'])
            ->assertRedirect(route('kaprodi.index'));
        $p->refresh();
        $this->assertSame('terverifikasi', $p->status);
        $this->assertSame('09:00', $p->jamUjianSingkat());
        Notification::assertNotSentTo($admin, NotifikasiPetugas::class, fn ($n) => $n->event === 'terjadwal');
        $this->actingAs($mhs)->get('/mahasiswa')->assertDontSee('Lab 2');

        // Finalkan & Publish -> status terjadwal, notif dikirim ke mahasiswa & admin
        $this->actingAs($kaprodi)->post("/kaprodi/jadwal/{$p->id}/finalkan")->assertRedirect(route('kaprodi.index', ['tab' => 'terjadwal']));
        $p->refresh();
        $this->assertSame('terjadwal', $p->status);
        Notification::assertSentTo($admin, NotifikasiPetugas::class, fn ($n) => $n->event === 'terjadwal');
        Notification::assertSentTo($mhs, StatusPendaftaran::class, fn ($n) => $n->p->status === 'terjadwal');

        $this->get('/kaprodi?tab=terjadwal')->assertSee('Lab 2');

        // Jadwal yang sudah dipublish bersifat final permanen (tidak dapat ditarik atau dihapus)
        $this->post("/kaprodi/jadwal/{$p->id}/tarik")->assertForbidden();
        $this->delete("/kaprodi/jadwal/{$p->id}")->assertForbidden();
        $this->assertSame('terjadwal', $p->fresh()->status);
        $this->get('/kaprodi/cetak-jadwal')
            ->assertOk()
            ->assertSee('JADWAL UJIAN SEMINAR KULIAH KERJA LAPANGAN (KKL) / MAGANG')
            ->assertSee('Ruang Lab 2')
            ->assertSee('09.00 - 09.30')
            ->assertSee('Ketua Penguji')
            ->assertSee('Rina Kartika');
        $this->get("/cetak/checklist/{$p->id}")->assertForbidden();
        $this->actingAs($admin)->get("/cetak/checklist/{$p->id}")->assertOk()->assertSee('Rina Kartika');

        // Mahasiswa melihat jadwalnya setelah dipublish
        $this->actingAs($mhs)->get('/mahasiswa')->assertSee('Rina Kartika')->assertSee('Lab 2');
    }

    public function test_jadwal_bentrok_ditolak(): void
    {
        $kaprodi = User::where('role', 'kaprodi')->first();
        $penguji = Dosen::create(['nama' => 'Penguji A', 'prodi_id' => $kaprodi->prodi_id]);
        $buat = function (string $nim) {
            $u = User::create(['name' => $nim, 'email' => "$nim@x.com", 'password' => 'x12345678', 'nim' => $nim]);

            return $u->pendaftaran()->create($this->dataForm(['nim' => $nim, 'nama' => $nim]) + ['status' => 'terverifikasi', 'ceklist' => [true, true, true, true]]);
        };
        $a = $buat('A1');
        $b = $buat('B1');
        $jadwal = ['dosen_penguji_id' => $penguji->id, 'tanggal_ujian' => '2026-12-22', 'jam_ujian' => '10:00', 'ruang' => 'Lab 1'];

        $this->actingAs($kaprodi)->post("/kaprodi/jadwal/{$a->id}", $jadwal)->assertSessionHasNoErrors();
        $this->post("/kaprodi/jadwal/{$b->id}", $jadwal)->assertSessionHasErrors('jam_ujian');
        $this->post("/kaprodi/jadwal/{$b->id}", ['jam_ujian' => '13:00'] + $jadwal)->assertSessionHasNoErrors();
    }

    public function test_kaprodi_prodi_lain_tidak_bisa_akses(): void
    {
        $manajemen = Prodi::where('nama', 'Manajemen (S1)')->first();
        $kaprodiManajemen = User::create(['name' => 'Kaprodi Manajemen', 'email' => 'mnj@x.com', 'password' => 'x12345678', 'role' => 'kaprodi', 'prodi_id' => $manajemen->id]);
        $kaprodiManajemen->forceFill(['email_verified_at' => now()])->save();
        $u = User::create(['name' => 'M', 'email' => 'm@x.com', 'password' => 'x12345678', 'nim' => 'N1']);
        $p = $u->pendaftaran()->create($this->dataForm() + ['status' => 'terverifikasi']);

        $this->actingAs($kaprodiManajemen)->get('/kaprodi')->assertDontSee($p->judul);
        $this->get("/kaprodi/jadwal/{$p->id}")->assertForbidden();
    }

    public function test_halaman_login_dan_daftar_tampil(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->get('/masuk')->assertOk()->assertSee('Masuk');
        $this->get('/daftar-akun')->assertOk()->assertSee('Ilmu Komputer (S1)');
        $this->get('/lupa-sandi')->assertOk();
    }

    public function test_mahasiswa_bisa_upload_dan_lihat_dokumen(): void
    {
        Storage::fake('local');

        $mhs = User::create(['name' => 'Sari', 'email' => 'sari@x.com', 'password' => 'rahasia123', 'nim' => '24552010099', 'role' => 'mahasiswa']);
        $mhs->forceFill(['email_verified_at' => now()])->save();

        $lain = User::create(['name' => 'Budi', 'email' => 'budi@x.com', 'password' => 'rahasia123', 'nim' => '24552010098', 'role' => 'mahasiswa']);
        $lain->forceFill(['email_verified_at' => now()])->save();

        $file = UploadedFile::fake()->create('konsultasi.pdf', 100, 'application/pdf');
        $this->actingAs($mhs)->post('/mahasiswa/pendaftaran', $this->dataForm(['berkas' => [0 => $file]]))
            ->assertRedirect(route('mahasiswa.index'));

        $p = Pendaftaran::first();
        $this->assertNotEmpty($p->berkas[0]);
        Storage::disk('local')->assertExists($p->berkas[0]);

        // Pemilik & admin bisa melihat, mahasiswa lain ditolak
        $this->get("/berkas/{$p->id}/0")->assertOk();
        $this->actingAs(User::where('role', 'admin')->first())->get("/berkas/{$p->id}/0")->assertOk();
        $this->actingAs($lain)->get("/berkas/{$p->id}/0")->assertForbidden();
    }

    public function test_admin_bisa_ubah_periode_aktif(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->post('/admin/periode', ['periode_aktif' => '2026/2027 Genap'])->assertRedirect();

        $mhs = User::create(['name' => 'Siti', 'email' => 'siti@x.com', 'password' => 'rahasia123', 'nim' => '24552010077', 'role' => 'mahasiswa']);
        $mhs->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($mhs)->post('/mahasiswa/pendaftaran', $this->dataForm(['nim' => '24552010077', 'nama' => 'Siti']))
            ->assertRedirect(route('mahasiswa.index'));

        $this->assertSame('2026/2027 Genap', Pendaftaran::where('nim', '24552010077')->first()->periode);
    }

    public function test_admin_bisa_lihat_daftar_mahasiswa_dan_verifikasi_email(): void
    {
        $mhs = User::create(['name' => 'Rizky', 'email' => 'rizky@x.com', 'password' => 'rahasia123', 'nim' => '24552010088', 'role' => 'mahasiswa']);
        $superadmin = User::where('role', 'superadmin')->first();

        $this->actingAs($superadmin)->get('/admin/mahasiswa')->assertOk()->assertSee('Rizky')->assertSee('Belum verifikasi');
        $this->post("/admin/mahasiswa/{$mhs->id}/verifikasi-email")->assertRedirect();
        $this->assertTrue($mhs->fresh()->hasVerifiedEmail());
    }

    public function test_admin_bisa_atur_pengaturan_email(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();

        $this->actingAs($superadmin)->get('/admin/pengaturan')->assertOk()->assertSee('Pengaturan Email');
        $this->post('/admin/pengaturan', [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_scheme' => 'smtp',
            'mail_username' => 'noreply@uss.ac.id',
            'mail_password' => 'rahasia-smtp',
            'mail_from_address' => 'noreply@uss.ac.id',
            'mail_from_name' => 'SISEMA USS',
        ])->assertRedirect();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame('rahasia-smtp', config('mail.mailers.smtp.password'));
    }

    public function test_mahasiswa_terjadwal_bisa_daftar_seminar_berikutnya(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $mhs = User::create(['name' => 'Dina', 'email' => 'dina@x.com', 'password' => 'rahasia123', 'nim' => '24552010055', 'prodi_id' => $prodi->id, 'role' => 'mahasiswa']);
        $mhs->forceFill(['email_verified_at' => now()])->save();

        $penguji = Dosen::where('prodi_id', $prodi->id)->where('id', '!=', Dosen::first()->id)->first();
        $mhs->pendaftarans()->create($this->dataForm(['nama' => 'Dina', 'nim' => '24552010055', 'jenis' => 'KKL']) + [
            'status' => 'terjadwal',
            'dosen_penguji_id' => $penguji->id,
            'tanggal_ujian' => '2026-12-21',
            'jam_ujian' => '09:00:00',
            'ruang' => 'Lab 1',
        ]);

        // Jenis sama di periode sama ditolak
        $this->actingAs($mhs)->post('/mahasiswa/pendaftaran', $this->dataForm(['nama' => 'Dina', 'nim' => '24552010055', 'jenis' => 'KKL']))
            ->assertSessionHasErrors('jenis');

        // Jenis berbeda (Proposal Skripsi) tanpa pembimbing 2 ditolak, dengan pembimbing 2 berhasil
        $this->actingAs($mhs)->post('/mahasiswa/pendaftaran', $this->dataForm(['nama' => 'Dina', 'nim' => '24552010055', 'jenis' => 'Proposal Skripsi', 'judul' => 'Sistem Deteksi Spam']))
            ->assertSessionHasErrors('dosen_pembimbing_2_id');

        $this->actingAs($mhs)->post('/mahasiswa/pendaftaran', $this->dataForm([
            'nama' => 'Dina',
            'nim' => '24552010055',
            'jenis' => 'Proposal Skripsi',
            'dosen_pembimbing_2_id' => $penguji->id,
            'judul' => 'Sistem Deteksi Spam',
        ]))->assertRedirect(route('mahasiswa.index'));

        $this->assertSame(2, $mhs->pendaftarans()->count());
        $this->get('/mahasiswa')->assertOk()->assertSee('Proposal Skripsi')->assertSee('KKL');

        // Admin bisa verifikasi Proposal Skripsi dengan 3 item checklist sesuai jenis
        $proposal = $mhs->pendaftarans()->where('jenis', 'Proposal Skripsi')->first();
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->post("/admin/pendaftaran/{$proposal->id}/verifikasi", ['ceklist' => [1, 1, 1]])
            ->assertRedirect(route('admin.index'));
        $this->assertSame('terverifikasi', $proposal->fresh()->status);
    }

    public function test_admin_bisa_kelola_tanggal_penting(): void
    {
        $ilkom = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $manajemen = Prodi::where('nama', 'Manajemen (S1)')->first();
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/admin/informasi')->assertOk()->assertSee('Informasi');

        $this->post('/admin/informasi', [
            'prodi_id' => $ilkom->id,
            'tanggal' => '20 Desember 2026',
            'judul' => 'Batas Pendaftaran Ilkom',
            'keterangan' => 'Wajib unggah semua berkas',
        ])->assertRedirect();

        $mhsIlkom = User::create(['name' => 'Tono', 'email' => 'tono@x.com', 'password' => 'rahasia123', 'nim' => '24552010066', 'prodi_id' => $ilkom->id, 'role' => 'mahasiswa']);
        $mhsIlkom->forceFill(['email_verified_at' => now()])->save();

        $mhsMnj = User::create(['name' => 'Budi', 'email' => 'budi2@x.com', 'password' => 'rahasia123', 'nim' => '24552010067', 'prodi_id' => $manajemen->id, 'role' => 'mahasiswa']);
        $mhsMnj->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($mhsIlkom)->get('/mahasiswa')->assertOk()
            ->assertSee('20 Desember 2026')
            ->assertSee('Batas Pendaftaran Ilkom');

        // Mahasiswa prodi lain tidak melihat tanggal penting khusus Ilkom
        $this->actingAs($mhsMnj)->get('/mahasiswa')->assertOk()->assertDontSee('Batas Pendaftaran Ilkom');

        $this->actingAs($admin)->delete('/admin/informasi/0')->assertRedirect();
        $this->actingAs($mhsIlkom)->get('/mahasiswa')->assertOk()->assertDontSee('Batas Pendaftaran Ilkom');
    }

    public function test_admin_buat_akun_dosen_dan_akses_dashboard_pembimbing(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();
        $dosen = Dosen::first();

        $this->actingAs($superadmin)->post('/admin/pengguna', [
            'name' => $dosen->nama,
            'email' => 'dosen@uss.ac.id',
            'role' => 'dosen',
            'dosen_id' => $dosen->id,
            'password' => 'rahasia123',
        ])->assertRedirect();

        $akunDosen = User::where('email', 'dosen@uss.ac.id')->first();
        $this->assertSame('dosen', $akunDosen->role);
        $this->assertSame($dosen->id, $akunDosen->dosen_id);

        $mhs = User::create(['name' => 'Rani', 'email' => 'rani@x.com', 'password' => 'rahasia123', 'nim' => '24552010090', 'role' => 'mahasiswa']);
        $mhs->forceFill(['email_verified_at' => now()])->save();
        $mhs->pendaftarans()->create($this->dataForm(['nama' => 'Rani', 'nim' => '24552010090', 'dosen_pembimbing_id' => $dosen->id, 'judul' => 'Audit Sistem Kampus']));

        $this->actingAs($akunDosen)->get('/dosen')
            ->assertOk()
            ->assertSee('Mahasiswa Bimbingan')
            ->assertSee('Audit Sistem Kampus');

        // Kaprodi yang terdaftar sebagai dosen juga memiliki menu Pembimbing & akses /dosen
        $kaprodi = User::where('role', 'kaprodi')->first();
        $this->actingAs($kaprodi)->get('/kaprodi')
            ->assertOk()
            ->assertSee('Menu Pembimbing')
            ->assertSee('Mahasiswa Bimbingan');
        $this->get('/dosen')->assertOk()->assertSee('Dashboard Pembimbing');
    }

    public function test_pembimbing_input_berita_acara_dan_upload_scan(): void
    {
        Storage::fake('local');

        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $dosen = Dosen::where('prodi_id', $prodi->id)->first();
        $penguji = Dosen::where('prodi_id', $prodi->id)->where('id', '!=', $dosen->id)->first();

        $akunDosen = User::create([
            'name' => $dosen->nama,
            'email' => 'pembimbing@uss.ac.id',
            'password' => 'rahasia123',
            'role' => 'dosen',
            'dosen_id' => $dosen->id,
            'prodi_id' => $prodi->id,
        ]);
        $akunDosen->forceFill(['email_verified_at' => now()])->save();

        $mhs = User::create(['name' => 'Fatra', 'email' => 'fatra@x.com', 'password' => 'rahasia123', 'nim' => '23542470005', 'prodi_id' => $prodi->id, 'role' => 'mahasiswa']);
        $mhs->forceFill(['email_verified_at' => now()])->save();

        $p = $mhs->pendaftarans()->create($this->dataForm([
            'nama' => 'Fatra',
            'nim' => '23542470005',
            'dosen_pembimbing_id' => $dosen->id,
        ]) + [
            'status' => 'terjadwal',
            'dokumen_jadwal' => 1,
            'dosen_penguji_id' => $penguji->id,
            'tanggal_ujian' => '2026-12-06',
            'jam_ujian' => '09:00:00',
            'ruang' => 'Lab 1',
        ]);

        $scan1 = UploadedFile::fake()->create('berita-acara.pdf', 300, 'application/pdf');
        $scan2 = UploadedFile::fake()->create('penilaian.pdf', 250, 'application/pdf');
        $this->actingAs($akunDosen)->post("/dosen/berita-acara/{$p->id}", [
            'tanggal_berita_acara' => '2026-12-06',
            'judul' => 'Teknik Pembenihan Ikan Nila Revisi',
            'hasil_status' => 'Lulus dengan syarat: Perbaikan laporan',
            'hasil_nilai' => 'A',
            'nilai_angka' => '86.30',
            'lampiran_keterangan' => ['Berita Acara Hasil Ujian', 'Lembar Penilaian Penguji'],
            'lampiran_file' => [$scan1, $scan2],
        ])->assertRedirect(route('dosen.index'));

        $p->refresh();
        $this->assertSame('Lulus dengan syarat: Perbaikan laporan', $p->hasil_status);
        $this->assertSame('A', $p->hasil_nilai);
        $this->assertSame('Teknik Pembenihan Ikan Nila Revisi', $p->judul);
        $this->assertCount(2, $p->daftarScanBeritaAcara());
        Storage::disk('local')->assertExists($p->berita_acara_files[0]['path']);
        Storage::disk('local')->assertExists($p->berita_acara_files[1]['path']);

        $this->actingAs($akunDosen)->get("/berita-acara/{$p->id}/scan/0")->assertOk();
        $this->actingAs($akunDosen)->get("/berita-acara/{$p->id}/scan/1")->assertOk();
        $this->actingAs($mhs)->get('/mahasiswa')->assertOk()
            ->assertSee('Lulus dengan syarat: Perbaikan laporan')
            ->assertSee('Nilai: A')
            ->assertSee('Lembar Penilaian Penguji');

        // Kaprodi & Admin bisa memantau status Berita Acara pada tab terjadwal
        $kaprodi = User::where('role', 'kaprodi')->first();
        $this->actingAs($kaprodi)->get('/kaprodi?tab=terjadwal&ba=sudah')
            ->assertOk()
            ->assertSee('Fatra')
            ->assertSee('Sudah · Nilai A')
            ->assertSee('Lembar Penilaian Penguji');

        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/admin?status=terjadwal&ba=sudah&prodi_id='.$prodi->id)
            ->assertOk()
            ->assertSee('Fatra')
            ->assertSee('Sudah · Nilai A')
            ->assertSee('Lembar Penilaian Penguji');

        // Kaprodi bisa memantau mahasiswa bimbingan seluruh dosen pembimbing di prodinya
        $this->actingAs($kaprodi)->get('/kaprodi/bimbingan')
            ->assertOk()
            ->assertSee('Mahasiswa Bimbingan Dosen')
            ->assertSee('Fatra')
            ->assertSee($dosen->nama);

        $this->get('/kaprodi/bimbingan?dosen_id='.$dosen->id)
            ->assertOk()
            ->assertSee('Fatra');

        // Kaprodi juga bisa mengisi Berita Acara jika pembimbing belum mengisi
        $p2 = $mhs->pendaftarans()->create($this->dataForm([
            'nama' => 'Fatra 2',
            'nim' => '23542470006',
            'jenis' => 'Magang',
            'dosen_pembimbing_id' => $dosen->id,
        ]) + [
            'status' => 'terjadwal',
            'dosen_penguji_id' => $penguji->id,
            'tanggal_ujian' => '2026-12-07',
            'jam_ujian' => '10:00:00',
            'ruang' => 'Lab 2',
        ]);

        $this->actingAs($kaprodi)->get("/dosen/berita-acara/{$p2->id}?asal=kaprodi")->assertOk()->assertSee('Berita Acara Hasil Ujian');
        $this->post("/dosen/berita-acara/{$p2->id}", [
            'asal' => 'kaprodi',
            'tanggal_berita_acara' => '2026-12-07',
            'judul' => 'Magang Kaprodi Input',
            'hasil_status' => 'Lulus tanpa syarat',
            'hasil_nilai' => 'A',
            'lampiran_keterangan' => ['Berita Acara'],
            'lampiran_file' => [UploadedFile::fake()->create('ba2.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('kaprodi.index', ['tab' => 'terjadwal']));

        $this->assertSame('Lulus tanpa syarat', $p2->fresh()->hasil_status);
    }

    public function test_kaprodi_upload_pedoman_dan_mahasiswa_unduh(): void
    {
        Storage::fake('local');

        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $prodiLain = Prodi::where('id', '!=', $prodi->id)->first();

        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first()
            ?? User::factory()->create(['role' => 'kaprodi', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        $mhsSama = User::factory()->create([
            'role' => 'mahasiswa',
            'prodi_id' => $prodi->id,
            'email_verified_at' => now(),
        ]);

        $mhsLain = User::factory()->create([
            'role' => 'mahasiswa',
            'prodi_id' => $prodiLain->id,
            'email_verified_at' => now(),
        ]);

        // Kaprodi mengakses halaman pedoman & upload file
        $this->actingAs($kaprodi)->get('/kaprodi/pedoman')->assertOk()->assertSee('Pedoman Seminar');

        $this->actingAs($kaprodi)->post('/kaprodi/pedoman', [
            'judul' => 'Pedoman Penulisan Skripsi 2026',
            'keterangan' => 'Wajib dibaca sebelum mendaftar seminar proposal.',
            'file' => UploadedFile::fake()->create('pedoman-skripsi.pdf', 150, 'application/pdf'),
        ])->assertRedirect(route('kaprodi.pedoman'));

        $pedoman = Pedoman::first();
        $this->assertNotNull($pedoman);
        $this->assertSame('Pedoman Penulisan Skripsi 2026', $pedoman->judul);
        $this->assertSame($prodi->id, $pedoman->prodi_id);
        Storage::disk('local')->assertExists($pedoman->file_path);

        // Mahasiswa prodi sama melihat pedoman di dashboard & bisa mengunduh
        $this->actingAs($mhsSama)->get('/mahasiswa')
            ->assertOk()
            ->assertSee('Pedoman Penulisan Skripsi 2026')
            ->assertSee('Wajib dibaca sebelum mendaftar seminar proposal.');

        $this->actingAs($mhsSama)->get("/pedoman/{$pedoman->id}/unduh")->assertOk();

        // Mahasiswa prodi lain ditolak (403)
        $this->actingAs($mhsLain)->get('/mahasiswa')
            ->assertOk()
            ->assertDontSee('Pedoman Penulisan Skripsi 2026');

        $this->actingAs($mhsLain)->get("/pedoman/{$pedoman->id}/unduh")->assertForbidden();

        // Kaprodi menghapus pedoman
        $this->actingAs($kaprodi)->from(route('kaprodi.pedoman'))
            ->delete("/kaprodi/pedoman/{$pedoman->id}")
            ->assertRedirect(route('kaprodi.pedoman'));

        $this->assertDatabaseMissing('pedomans', ['id' => $pedoman->id]);
        Storage::disk('local')->assertMissing($pedoman->file_path);
    }

    public function test_admin_pengguna_menampilkan_daftar_seluruh_dosen_dan_filter_prodi(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();
        $ilkom = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $manajemen = Prodi::where('nama', 'Manajemen (S1)')->first();

        $dosenIlkom = Dosen::where('prodi_id', $ilkom->id)->first();
        $dosenManajemen = Dosen::where('prodi_id', $manajemen->id)->first();

        $this->actingAs($superadmin)->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Daftar Seluruh Dosen')
            ->assertSee($dosenIlkom->nama)
            ->assertSee($dosenManajemen->nama);

        $this->actingAs($superadmin)->get('/admin/pengguna?prodi_id=' . $ilkom->id)
            ->assertOk()
            ->assertSee('<b>' . e($dosenIlkom->nama) . '</b>', false)
            ->assertDontSee('<b>' . e($dosenManajemen->nama) . '</b>', false);

        // Hapus dosen yang belum dipakai di pendaftaran -> berhasil
        $dosenBaru = Dosen::create(['nama' => 'Dosen Sementara', 'nidn' => '999999', 'prodi_id' => $ilkom->id]);
        $this->actingAs($superadmin)->from('/admin/pengguna')->delete("/admin/dosen/{$dosenBaru->id}")
            ->assertRedirect('/admin/pengguna');
        $this->assertDatabaseMissing('dosens', ['id' => $dosenBaru->id]);

        // Dosen yang masih dipakai di pendaftaran tidak bisa dihapus
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $ilkom->id, 'email_verified_at' => now()]);
        $mhs->pendaftarans()->create($this->dataForm(['prodi_id' => $ilkom->id, 'dosen_pembimbing_id' => $dosenIlkom->id]));
        $this->actingAs($superadmin)->from('/admin/pengguna')->delete("/admin/dosen/{$dosenIlkom->id}")
            ->assertSessionHasErrors('dosen');
        $this->assertDatabaseHas('dosens', ['id' => $dosenIlkom->id]);
    }

    public function test_kaprodi_finalkan_semua_bisa_pilih_kirim_email_atau_tidak(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $penguji = Dosen::where('prodi_id', $prodi->id)->first();

        $mhs1 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $p1 = $mhs1->pendaftarans()->create($this->dataForm([
            'nama' => 'Draf Tanpa Email',
            'nim' => '24001',
            'dosen_pembimbing_id' => $penguji->id,
        ]) + [
            'status' => 'terverifikasi',
            'dosen_penguji_id' => $penguji->id,
            'tanggal_ujian' => '2026-12-20',
            'jam_ujian' => '09:00:00',
            'ruang' => 'RK 101',
        ]);

        // Publish tanpa mengirim email
        $this->actingAs($kaprodi)->post('/kaprodi/finalkan-semua', ['kirim_email' => '0'])
            ->assertRedirect(route('kaprodi.index', ['tab' => 'terjadwal']));

        $this->assertSame('terjadwal', $p1->fresh()->status);
        Notification::assertNothingSent();

        $dosens = Dosen::where('prodi_id', $prodi->id)->take(3)->get();
        $akunPembimbing = User::factory()->create(['role' => 'dosen', 'prodi_id' => $prodi->id, 'dosen_id' => $dosens[1]->id, 'email_verified_at' => now()]);
        $akunPenguji = User::factory()->create(['role' => 'dosen', 'prodi_id' => $prodi->id, 'dosen_id' => $dosens[2]->id, 'email_verified_at' => now()]);
        $admin = User::where('role', 'admin')->first();

        $mhs2 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $p2 = $mhs2->pendaftarans()->create($this->dataForm([
            'nama' => 'Draf Dengan Email',
            'nim' => '24002',
            'dosen_pembimbing_id' => $dosens[1]->id,
        ]) + [
            'status' => 'terverifikasi',
            'dosen_penguji_id' => $dosens[2]->id,
            'tanggal_ujian' => '2026-12-21',
            'jam_ujian' => '10:00:00',
            'ruang' => 'RK 102',
        ]);

        // Publish dengan mengirim email -> mahasiswa, pembimbing, penguji & admin menerima notifikasi email
        $this->actingAs($kaprodi)->post('/kaprodi/finalkan-semua', ['kirim_email' => '1'])
            ->assertRedirect(route('kaprodi.index', ['tab' => 'terjadwal']));

        $this->assertSame('terjadwal', $p2->fresh()->status);
        Notification::assertSentTo($mhs2, StatusPendaftaran::class);
        Notification::assertSentTo($admin, NotifikasiPetugas::class, fn ($n) => $n->event === 'terjadwal' && in_array('mail', $n->via($admin), true));
        Notification::assertSentTo($akunPembimbing, NotifikasiPetugas::class, fn ($n) => $n->event === 'jadwal_dosen' && in_array('mail', $n->via($akunPembimbing), true));
        Notification::assertSentTo($akunPenguji, NotifikasiPetugas::class, fn ($n) => $n->event === 'jadwal_dosen' && in_array('mail', $n->via($akunPenguji), true));
    }

    public function test_kaprodi_upload_dan_hapus_scan_ttd_cetak_jadwal(): void
    {
        Storage::fake('local');

        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();

        // Upload scan TTD
        $this->actingAs($kaprodi)->from('/kaprodi')->post('/kaprodi/ttd', [
            'ttd' => UploadedFile::fake()->image('ttd-kaprodi.png', 200, 80),
        ])->assertRedirect('/kaprodi');

        $kaprodi = $kaprodi->fresh();
        $this->assertNotNull($kaprodi->ttd_path);
        Storage::disk('local')->assertExists($kaprodi->ttd_path);

        // Preview route & tampil di cetak jadwal
        $this->actingAs($kaprodi)->get('/kaprodi/ttd')->assertOk();
        $this->actingAs($kaprodi)->get('/kaprodi/cetak-jadwal')
            ->assertOk()
            ->assertSee('data:image/png;base64,', false);

        // Hapus scan TTD
        $oldPath = $kaprodi->ttd_path;
        $this->actingAs($kaprodi)->from('/kaprodi')->delete('/kaprodi/ttd')
            ->assertRedirect('/kaprodi');

        $this->assertNull($kaprodi->fresh()->ttd_path);
        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_mahasiswa_ubah_email_kirim_ulang_verifikasi(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $mhs = User::factory()->create([
            'role' => 'mahasiswa',
            'prodi_id' => $prodi->id,
            'email' => 'lama@example.com',
            'password' => 'rahasia123',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($mhs)->get('/mahasiswa/email')
            ->assertOk()
            ->assertSee('Ubah Email Akun')
            ->assertSee('lama@example.com');

        // Kata sandi salah ditolak
        $this->actingAs($mhs)->from('/mahasiswa/email')->post('/mahasiswa/email', [
            'email' => 'baru@example.com',
            'password' => 'salah123',
        ])->assertSessionHasErrors('password');

        // Kata sandi benar -> email berubah, email_verified_at direset, dan verifikasi dikirim
        $this->actingAs($mhs)->post('/mahasiswa/email', [
            'email' => 'baru@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $mhs = $mhs->fresh();
        $this->assertSame('baru@example.com', $mhs->email);
        $this->assertNull($mhs->email_verified_at);
        Notification::assertSentTo($mhs, VerifyEmail::class);
    }

    public function test_mahasiswa_bisa_cetak_jadwal_prodi(): void
    {
        Storage::fake('local');

        $ilkom = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $manajemen = Prodi::where('nama', 'Manajemen (S1)')->first();
        $kaprodiIlkom = User::where('role', 'kaprodi')->where('prodi_id', $ilkom->id)->first();
        $dosenIlkom = Dosen::where('prodi_id', $ilkom->id)->first();
        $dosenManajemen = Dosen::where('prodi_id', $manajemen->id)->first();

        // Kaprodi upload scan TTD & atur tanggal cetak
        $this->actingAs($kaprodiIlkom)->post('/kaprodi/ttd', [
            'ttd' => UploadedFile::fake()->image('ttd-ilkom.png', 200, 80),
        ]);
        $this->actingAs($kaprodiIlkom)->postJson('/kaprodi/tanggal-cetak', [
            'tanggal_ttd' => '2026-12-25',
        ])->assertOk();

        $mhsIlkom = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $ilkom->id, 'email_verified_at' => now()]);
        $mhsManajemen = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $manajemen->id, 'email_verified_at' => now()]);

        $mhsIlkom->pendaftarans()->create($this->dataForm([
            'nama' => 'Peserta Ilkom Terjadwal',
            'nim' => '25001',
            'prodi_id' => $ilkom->id,
            'dosen_pembimbing_id' => $dosenIlkom->id,
        ]) + [
            'status' => 'terjadwal',
            'dokumen_jadwal' => 1,
            'dosen_penguji_id' => $dosenIlkom->id,
            'tanggal_ujian' => '2026-12-22',
            'jam_ujian' => '09:00:00',
            'ruang' => 'Lab Komputer',
        ]);

        $mhsManajemen->pendaftarans()->create($this->dataForm([
            'nama' => 'Peserta Manajemen Terjadwal',
            'nim' => '25002',
            'prodi_id' => $manajemen->id,
            'dosen_pembimbing_id' => $dosenManajemen->id,
        ]) + [
            'status' => 'terjadwal',
            'dokumen_jadwal' => 1,
            'dosen_penguji_id' => $dosenManajemen->id,
            'tanggal_ujian' => '2026-12-22',
            'jam_ujian' => '10:00:00',
            'ruang' => 'RK 101',
        ]);

        $this->actingAs($mhsIlkom)->get('/mahasiswa/cetak-jadwal')
            ->assertOk()
            ->assertSee('Peserta Ilkom Terjadwal')
            ->assertDontSee('Peserta Manajemen Terjadwal')
            ->assertSee($kaprodiIlkom->name)
            ->assertSee('25 Desember 2026')
            ->assertSee('data:image/png;base64,', false);
    }

    public function test_notifikasi_lonceng_setiap_akun_dan_tandai_dibaca(): void
    {
        $admin = User::where('role', 'admin')->first();
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        // Pastikan StatusPendaftaran & NotifikasiPetugas aktifkan channel database
        $p = $mhs->pendaftarans()->create($this->dataForm(['prodi_id' => $prodi->id]));
        $this->assertContains('database', (new StatusPendaftaran($p))->via($mhs));
        $this->assertContains('database', (new NotifikasiPetugas($p, 'daftar_baru'))->via($admin));
        $this->assertContains('database', (new NotifikasiPetugas($p, 'jadwal_dosen'))->via($admin));

        // Buat 2 notifikasi database untuk mahasiswa
        $n1 = $mhs->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => StatusPendaftaran::class,
            'data' => ['judul' => 'Jadwal Seminar Terbit', 'pesan' => 'Ruang RK 101', 'url' => '/mahasiswa'],
        ]);
        $n2 = $mhs->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => StatusPendaftaran::class,
            'data' => ['judul' => 'Berkas Terverifikasi', 'pesan' => 'Menunggu jadwal', 'url' => '/mahasiswa'],
        ]);

        // Lonceng tampil dengan badge angka 2
        $this->actingAs($mhs)->get('/mahasiswa')
            ->assertOk()
            ->assertSee('id="notif-toggle"', false)
            ->assertSee('Jadwal Seminar Terbit')
            ->assertSee('Notifikasi (2)');

        // Buka satu notifikasi -> ditandai dibaca & redirect ke url
        $this->actingAs($mhs)->get("/notifikasi/{$n1->id}/buka")
            ->assertRedirect('/mahasiswa');
        $this->assertNotNull($n1->fresh()->read_at);
        $this->assertNull($n2->fresh()->read_at);

        // Tandai semua dibaca
        $this->actingAs($mhs)->from('/mahasiswa')->post('/notifikasi/baca-semua')
            ->assertRedirect('/mahasiswa');
        $this->assertSame(0, $mhs->fresh()->unreadNotifications()->count());
    }

    public function test_admin_kelola_daftar_ruangan(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();

        $this->actingAs($superadmin)->get('/admin/ruangan')
            ->assertOk()
            ->assertSee('Daftar Ruangan')
            ->assertSee('Kampus A - RK 101');

        // Tambah ruangan baru
        $this->actingAs($superadmin)->from('/admin/ruangan')->post('/admin/ruangan', [
            'kampus' => 'Kampus A',
            'nama' => 'Kampus A - RK 999',
        ])->assertRedirect('/admin/ruangan');

        $this->assertContains('Kampus A - RK 999', \App\Models\Setting::ruangan()['Kampus A'] ?? []);

        // Ubah ruangan
        $this->actingAs($superadmin)->from('/admin/ruangan')->patch('/admin/ruangan', [
            'kampus_lama' => 'Kampus A',
            'nama_lama' => 'Kampus A - RK 999',
            'kampus' => 'Kampus B',
            'nama' => 'Kampus B - RK 888',
        ])->assertRedirect('/admin/ruangan');

        $this->assertNotContains('Kampus A - RK 999', \App\Models\Setting::ruangan()['Kampus A'] ?? []);
        $this->assertContains('Kampus B - RK 888', \App\Models\Setting::ruangan()['Kampus B'] ?? []);

        // Hapus ruangan
        $this->actingAs($superadmin)->from('/admin/ruangan')->delete('/admin/ruangan', [
            'kampus' => 'Kampus B',
            'nama' => 'Kampus B - RK 888',
        ])->assertRedirect('/admin/ruangan');

        $this->assertNotContains('Kampus B - RK 888', \App\Models\Setting::ruangan()['Kampus B'] ?? []);
    }

    public function test_kaprodi_checklist_publish_terpilih_dan_publish_berikutnya_tanggal_sama(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $dosens = Dosen::where('prodi_id', $prodi->id)->take(3)->get();

        $mhs1 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $mhs2 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        $p1 = $mhs1->pendaftarans()->create($this->dataForm([
            'nama' => 'Batch Pertama',
            'nim' => '26001',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + [
            'status' => 'terverifikasi',
            'dosen_penguji_id' => $dosens[1]->id,
            'tanggal_ujian' => '2026-12-26',
            'jam_ujian' => '08:30:00',
            'ruang' => 'Kampus A - RK 101',
        ]);

        $p2 = $mhs2->pendaftarans()->create($this->dataForm([
            'nama' => 'Batch Kedua Tanggal Sama',
            'nim' => '26002',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + [
            'status' => 'terverifikasi',
            'dosen_penguji_id' => $dosens[2]->id,
            'tanggal_ujian' => '2026-12-26',
            'jam_ujian' => '10:00:00',
            'ruang' => 'Kampus A - RK 102',
        ]);

        // Halaman kaprodi menampilkan checkbox untuk memilih jadwal
        $this->actingAs($kaprodi)->get('/kaprodi')
            ->assertOk()
            ->assertSee('class="cek-draf"', false);

        // Publish hanya yang dicentang ($p1)
        $this->actingAs($kaprodi)->post('/kaprodi/finalkan-semua', [
            'ids' => [$p1->id],
            'kirim_email' => '0',
        ])->assertRedirect(route('kaprodi.index', ['tab' => 'terjadwal']));

        $this->assertSame('terjadwal', $p1->fresh()->status);
        $this->assertSame('terverifikasi', $p2->fresh()->status);

        // Publish berikutnya untuk tanggal & hari yang sama ($p2)
        $this->actingAs($kaprodi)->post('/kaprodi/finalkan-semua', [
            'ids' => [$p2->id],
            'kirim_email' => '0',
        ])->assertRedirect(route('kaprodi.index', ['tab' => 'terjadwal']));

        $this->assertSame('terjadwal', $p2->fresh()->status);
    }

    public function test_admin_verifikasi_dari_daftar_mahasiswa_kembali_ke_daftar_mahasiswa(): void
    {
        $admin = User::where('role', 'admin')->first();
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $p = $mhs->pendaftarans()->create($this->dataForm(['prodi_id' => $prodi->id]));

        $this->actingAs($admin)->get("/admin/pendaftaran/{$p->id}?asal=mahasiswa")
            ->assertOk()
            ->assertSee('name="asal" value="mahasiswa"', false);

        $this->actingAs($admin)->post("/admin/pendaftaran/{$p->id}/verifikasi", [
            'asal' => 'mahasiswa',
            'ceklist' => [1, 1, 1, 1],
        ])->assertRedirect(route('admin.mahasiswa'));

        $this->assertSame('terverifikasi', $p->fresh()->status);
    }

    public function test_kaprodi_final_jadwal_permanen_dan_dokumen_susulan_tanggal_sama(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $dosens = Dosen::where('prodi_id', $prodi->id)->take(3)->get();

        $mhs1 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $mhs2 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        $p1 = $mhs1->pendaftarans()->create($this->dataForm([
            'nama' => 'Mahasiswa Dokumen Satu',
            'nim' => '27001',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + [
            'status' => 'terverifikasi',
            'dosen_penguji_id' => $dosens[1]->id,
            'tanggal_ujian' => '2026-12-28',
            'jam_ujian' => '08:30:00',
            'ruang' => 'Kampus A - RK 101',
        ]);

        // Jadwal susulan (mhs2) pada hari dan tanggal yang sama, masih draf
        $p2 = $mhs2->pendaftarans()->create($this->dataForm([
            'nama' => 'Mahasiswa Susulan Tanggal Sama',
            'nim' => '27002',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + [
            'status' => 'terverifikasi',
            'dosen_penguji_id' => $dosens[2]->id,
            'tanggal_ujian' => '2026-12-28',
            'jam_ujian' => '10:00:00',
            'ruang' => 'Kampus A - RK 102',
        ]);

        // Kaprodi Publish p1 -> langsung final permanen sebagai Dokumen #1, p2 tetap draf
        $this->actingAs($kaprodi)->post('/kaprodi/finalkan-semua', ['ids' => [$p1->id], 'kirim_email' => '0'])
            ->assertRedirect(route('kaprodi.index', ['tab' => 'terjadwal']));

        $this->assertSame('terjadwal', $p1->fresh()->status);
        $this->assertSame(1, $p1->fresh()->dokumen_jadwal);
        $this->assertSame('terverifikasi', $p2->fresh()->status);
        $this->assertNull($p2->fresh()->dokumen_jadwal);

        // Setelah dipublish, p1 tidak bisa diubah, ditarik, atau dihapus
        $this->actingAs($kaprodi)->post("/kaprodi/jadwal/{$p1->id}/tarik")->assertForbidden();
        $this->actingAs($kaprodi)->delete("/kaprodi/jadwal/{$p1->id}")->assertForbidden();
        $this->actingAs($kaprodi)->post("/kaprodi/jadwal/{$p1->id}", [
            'dosen_penguji_id' => $dosens[2]->id,
            'tanggal_ujian' => '2026-12-29',
            'jam_ujian' => '09:00',
            'ruang' => 'Kampus A - RK 102',
        ])->assertForbidden();

        // Sebelum p2 dipublish, mhs2/penguji/admin belum melihat p2 di jadwal final
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/admin?status=terjadwal')
            ->assertOk()
            ->assertSee('Mahasiswa Dokumen Satu')
            ->assertDontSee('Mahasiswa Susulan Tanggal Sama');

        $akunPenguji = User::factory()->create(['role' => 'dosen', 'prodi_id' => $prodi->id, 'dosen_id' => $dosens[2]->id, 'email_verified_at' => now()]);
        $this->actingAs($akunPenguji)->get('/dosen?tab=menguji')
            ->assertOk()
            ->assertDontSee('Mahasiswa Susulan Tanggal Sama');

        $this->actingAs($mhs2)->get('/mahasiswa/cetak-jadwal')->assertForbidden();
        $this->actingAs($mhs2)->get('/mahasiswa')->assertOk()->assertDontSee('Cetak Jadwal')->assertDontSee('Kampus A - RK 102');

        // Publish jadwal susulan (p2) pada tanggal sama -> jadi Dokumen #2, kini muncul ke mhs2, dosen, dan admin
        $this->actingAs($kaprodi)->post('/kaprodi/finalkan-semua', ['ids' => [$p2->id], 'kirim_email' => '0'])
            ->assertRedirect(route('kaprodi.index', ['tab' => 'terjadwal']));

        $this->assertSame('terjadwal', $p2->fresh()->status);
        $this->assertSame(2, $p2->fresh()->dokumen_jadwal);

        // Cetak dokumen #1 hanya berisi p1, sedangkan cetak dokumen #2 hanya berisi p2
        $this->actingAs($kaprodi)->get('/kaprodi/cetak-jadwal?dokumen=1')
            ->assertOk()
            ->assertSee('Mahasiswa Dokumen Satu')
            ->assertDontSee('Mahasiswa Susulan Tanggal Sama');

        $this->actingAs($kaprodi)->get('/kaprodi/cetak-jadwal?dokumen=2')
            ->assertOk()
            ->assertSee('Mahasiswa Susulan Tanggal Sama')
            ->assertDontSee('Mahasiswa Dokumen Satu');

        $this->actingAs($akunPenguji)->get('/dosen?tab=menguji')
            ->assertOk()
            ->assertSee('Mahasiswa Susulan Tanggal Sama');

        $this->actingAs($admin)->get('/admin?status=terjadwal')
            ->assertOk()
            ->assertSee('Mahasiswa Dokumen Satu')
            ->assertSee('Mahasiswa Susulan Tanggal Sama');

        // Cetak jadwal mahasiswa sesuai dokumen masing-masing
        $this->actingAs($mhs1)->get('/mahasiswa/cetak-jadwal')
            ->assertOk()
            ->assertSee('Mahasiswa Dokumen Satu')
            ->assertDontSee('Mahasiswa Susulan Tanggal Sama');

        $this->actingAs($mhs2)->get('/mahasiswa/cetak-jadwal')
            ->assertOk()
            ->assertSee('Mahasiswa Susulan Tanggal Sama')
            ->assertDontSee('Mahasiswa Dokumen Satu');

        // Tarik ke draf via checklist (/kaprodi/tarik-jadwal) tidak menarik yang sudah final permanen, hanya yang belum dikunci
        $mhs3 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $p3 = $mhs3->pendaftarans()->create($this->dataForm([
            'nama' => 'Mahasiswa Tarik Massal',
            'nim' => '27003',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + [
            'status' => 'terjadwal',
            'dosen_penguji_id' => $dosens[1]->id,
            'tanggal_ujian' => '2026-12-29',
            'jam_ujian' => '11:00:00',
            'ruang' => 'Kampus A - RK 103',
        ]);

        $this->actingAs($kaprodi)->post('/kaprodi/tarik-jadwal', ['ids' => [$p3->id]])
            ->assertRedirect(route('kaprodi.index'));
        $this->assertSame('terverifikasi', $p3->fresh()->status);
        $this->assertSame('terjadwal', $p1->fresh()->status);

        // Cetak draf hanya menampilkan draf (p3), bukan yang sudah terjadwal (p1)
        $this->actingAs($kaprodi)->get('/kaprodi/cetak-jadwal?dokumen=draf')
            ->assertOk()
            ->assertSee('DRAF JADWAL UJIAN SEMINAR')
            ->assertSee('Mahasiswa Tarik Massal')
            ->assertDontSee('Mahasiswa Dokumen Satu');
    }

    public function test_kaprodi_sort_by_pada_penjadwalan(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $dosens = Dosen::where('prodi_id', $prodi->id)->take(3)->get();

        $mhs1 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $mhs2 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        $mhs1->pendaftarans()->create($this->dataForm([
            'nama' => 'Zaki Mahasiswa',
            'nim' => '28002',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + [
            'status' => 'terjadwal',
            'dosen_penguji_id' => $dosens[1]->id,
            'tanggal_ujian' => '2026-12-20',
            'jam_ujian' => '09:00:00',
            'ruang' => 'Kampus B - RK401',
        ]);

        $mhs2->pendaftarans()->create($this->dataForm([
            'nama' => 'Andi Mahasiswa',
            'nim' => '28001',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + [
            'status' => 'terjadwal',
            'dosen_penguji_id' => $dosens[2]->id,
            'tanggal_ujian' => '2026-12-25',
            'jam_ujian' => '10:00:00',
            'ruang' => 'Kampus A - RK 101',
        ]);

        $this->actingAs($kaprodi)->get('/kaprodi?tab=terjadwal&sort=nama_asc')
            ->assertOk()
            ->assertSeeInOrder(['Andi Mahasiswa', 'Zaki Mahasiswa']);

        $this->actingAs($kaprodi)->get('/kaprodi?tab=terjadwal&sort=tanggal_desc')
            ->assertOk()
            ->assertSeeInOrder(['Andi Mahasiswa', 'Zaki Mahasiswa']);

        $this->actingAs($kaprodi)->get('/kaprodi?tab=terjadwal&sort=ruang')
            ->assertOk()
            ->assertSeeInOrder(['Andi Mahasiswa', 'Zaki Mahasiswa']);

        $this->actingAs($kaprodi)->get('/kaprodi?tab=terjadwal&sort=pembimbing')
            ->assertOk();

        $this->actingAs($kaprodi)->get('/kaprodi?tab=terjadwal&sort=penguji')
            ->assertOk();

        // Mahasiswa baru yang belum dijadwalkan otomatis mendapat default tanggal ujian dari jadwal terakhir (2026-12-25)
        $mhsBaru = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $pBaru = $mhsBaru->pendaftarans()->create($this->dataForm([
            'nama' => 'Mahasiswa Baru Belum Jadwal',
            'nim' => '28003',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + ['status' => 'terverifikasi']);

        $this->actingAs($kaprodi)->get('/kaprodi')
            ->assertOk()
            ->assertSee('value="2026-12-25"', false);

        $this->actingAs($kaprodi)->get("/kaprodi/jadwal/{$pBaru->id}")
            ->assertOk()
            ->assertSee('value="2026-12-25"', false);
    }

    public function test_admin_daftar_mahasiswa_filter_jenis_dan_periode(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();
        $admin = User::where('role', 'admin')->first();
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();

        $mhsKkl = User::factory()->create(['name' => 'Mahasiswa KKL Filter', 'role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $mhsSkripsi = User::factory()->create(['name' => 'Mahasiswa Skripsi Filter', 'role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        $mhsKkl->pendaftarans()->create($this->dataForm(['nama' => 'Mahasiswa KKL Filter', 'nim' => '29001', 'jenis' => 'KKL', 'periode' => '2026/2027 Ganjil']));
        $mhsSkripsi->pendaftarans()->create($this->dataForm(['nama' => 'Mahasiswa Skripsi Filter', 'nim' => '29002', 'jenis' => 'Skripsi', 'periode' => '2026/2027 Genap']));

        $this->actingAs($superadmin)->get('/admin/mahasiswa?jenis=Skripsi')
            ->assertOk()
            ->assertSee('Mahasiswa Skripsi Filter')
            ->assertDontSee('Mahasiswa KKL Filter');

        $this->actingAs($superadmin)->get('/admin/mahasiswa?periode=' . urlencode('2026/2027 Ganjil'))
            ->assertOk()
            ->assertSee('Mahasiswa KKL Filter')
            ->assertDontSee('Mahasiswa Skripsi Filter');

        // Filter jenis pada halaman Verifikasi berkas pendaftaran (/admin)
        $this->actingAs($admin)->get('/admin?status=menunggu&jenis=Skripsi')
            ->assertOk()
            ->assertSee('Mahasiswa Skripsi Filter')
            ->assertDontSee('Mahasiswa KKL Filter');
    }

    public function test_jadwal_menguji_dosen_tidak_ada_input_berita_acara(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $dosens = Dosen::where('prodi_id', $prodi->id)->take(2)->get();
        $akunPenguji = User::factory()->create(['role' => 'dosen', 'prodi_id' => $prodi->id, 'dosen_id' => $dosens[1]->id, 'email_verified_at' => now()]);
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        $p = $mhs->pendaftarans()->create($this->dataForm([
            'nama' => 'Peserta Menguji Saja',
            'nim' => '29500',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + [
            'status' => 'terjadwal',
            'dokumen_jadwal' => 1,
            'dosen_penguji_id' => $dosens[1]->id,
            'tanggal_ujian' => '2026-12-26',
            'jam_ujian' => '09:00:00',
            'ruang' => 'RK 101',
        ]);

        $this->actingAs($akunPenguji)->get('/dosen?tab=menguji')
            ->assertOk()
            ->assertSee('Peserta Menguji Saja')
            ->assertDontSee('Input Berita Acara');

        $this->actingAs($akunPenguji)->get("/dosen/berita-acara/{$p->id}")->assertForbidden();
    }

    public function test_alur_surat_pengantar_penelitian_dan_magang(): void
    {
        Storage::fake('local');

        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $admin = User::where('role', 'admin')->first();
        $mhs = User::factory()->create(['name' => 'Budi Santoso', 'nim' => '2455201099', 'role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $mhsLain = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        // 1. Mahasiswa mengajukan surat pengantar penelitian -> notif ke admin
        $this->actingAs($mhs)->get('/mahasiswa/surat-pengantar')->assertOk()->assertSee('Ajukan Surat Pengantar');

        $this->actingAs($mhs)->post('/mahasiswa/surat-pengantar', [
            'jenis' => 'Penelitian',
            'nama' => 'Budi Santoso',
            'nim' => '2455201099',
            'semester' => 7,
            'no_hp' => '081234567890',
            'kepada' => 'Kepala Dinas Kominfo Palembang',
            'instansi' => 'Dinas Kominfo Kota Palembang',
            'alamat_instansi' => 'Jl. Merdeka No. 1 Palembang',
            'judul' => 'Analisis Keamanan Jaringan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2027-01-22',
        ])->assertRedirect(route('mahasiswa.surat.index'));

        $surat = SuratPengantar::first();
        $this->assertNotNull($surat);
        $this->assertSame('menunggu', $surat->status);
        Notification::assertSentTo($admin, NotifikasiSuratPengantar::class, fn ($n) => $n->event === 'pengajuan_baru');

        // 2. Admin menyimpan nomor surat, Dekan & scan TTD Dekan, lalu generate/cetak surat
        $this->actingAs($admin)->get('/admin/surat-pengantar')->assertOk()->assertSee('Dinas Kominfo Kota Palembang');
        $this->actingAs($admin)->post("/admin/surat-pengantar/{$surat->id}/simpan-draft", [
            'nomor_surat' => '015/FIK-USS/XII/2026',
            'lampiran' => '1 (satu) berkas',
            'tanggal_surat' => '2026-12-21',
            'nama_dekan' => 'Dr. Hadi Syaputra, S.Kom., M.Kom',
            'nidn_dekan' => '7363761662130133',
            'ttd_dekan' => UploadedFile::fake()->image('ttd-dekan.png', 200, 80),
        ])->assertRedirect();

        $this->actingAs($admin)->get("/admin/surat-pengantar/{$surat->id}/cetak")
            ->assertOk()
            ->assertSee('015/FIK-USS/XII/2026')
            ->assertSee('1 (satu) berkas')
            ->assertSee('Permohonan Izin Penelitian')
            ->assertSee('Dekan,')
            ->assertSee('Dr. Hadi Syaputra, S.Kom., M.Kom')
            ->assertSee('data:image/png;base64,', false);

        // 3. Admin mengunggah scan surat bertanda tangan & cap Dekan, kirim ke mahasiswa
        $this->actingAs($admin)->post("/admin/surat-pengantar/{$surat->id}/kirim", [
            'file_surat' => UploadedFile::fake()->create('surat-ttd-dekan.pdf', 250, 'application/pdf'),
        ])->assertRedirect(route('admin.surat.index', ['status' => 'selesai']));

        $surat = $surat->fresh();
        $this->assertSame('selesai', $surat->status);
        Storage::disk('local')->assertExists($surat->file_surat);
        Notification::assertSentTo($mhs, NotifikasiSuratPengantar::class, fn ($n) => $n->event === 'selesai');

        // 4. Mahasiswa pemilik dapat melihat & mengunduh surat, mahasiswa lain ditolak (403)
        $this->actingAs($mhs)->get('/mahasiswa/surat-pengantar')
            ->assertOk()
            ->assertSee('Unduh Surat Resmi');
        $this->actingAs($mhs)->get("/surat-pengantar/{$surat->id}/unduh")->assertOk();
        $this->actingAs($mhsLain)->get("/surat-pengantar/{$surat->id}/unduh")->assertForbidden();

        // 5. Pengajuan Magang / KKL tidak membutuhkan judul
        $this->actingAs($mhs)->post('/mahasiswa/surat-pengantar', [
            'jenis' => 'Magang / KKL',
            'nama' => 'Budi Santoso',
            'nim' => '2455201099',
            'semester' => 7,
            'kepada' => 'Kepala Dinas Kelautan',
            'instansi' => 'Dinas Kelautan & Perikanan',
            'alamat_instansi' => 'Tempat.',
        ])->assertRedirect(route('mahasiswa.surat.index'));

        $suratMagang = SuratPengantar::where('jenis', 'Magang / KKL')->first();
        $this->assertNotNull($suratMagang);

        // Mahasiswa dapat mengedit pengajuan yang masih berstatus menunggu
        $this->actingAs($mhs)->get("/mahasiswa/surat-pengantar?edit={$suratMagang->id}")
            ->assertOk()
            ->assertSee('Ubah Pengajuan Surat Pengantar');

        $this->actingAs($mhs)->post('/mahasiswa/surat-pengantar', [
            'surat_id' => $suratMagang->id,
            'jenis' => 'Magang / KKL',
            'nama' => 'Budi Santoso',
            'nim' => '2455201099',
            'semester' => 7,
            'kepada' => 'Kepala Dinas Kelautan',
            'instansi' => 'Dinas Kelautan & Perikanan Sumsel',
            'alamat_instansi' => 'Tempat.',
        ])->assertRedirect(route('mahasiswa.surat.index'));
        $this->assertSame('Dinas Kelautan & Perikanan Sumsel', $suratMagang->fresh()->instansi);

        // Admin juga dapat mengedit data yang diinput mahasiswa sebelum cetak
        $this->actingAs($admin)->post("/admin/surat-pengantar/{$suratMagang->id}/ubah-data", [
            'jenis' => 'Magang / KKL',
            'prodi_id' => $prodi->id,
            'nama' => 'Budi Santoso Revisi',
            'nim' => '2455201099',
            'semester' => 7,
            'kepada' => 'Kepala Dinas Kelautan',
            'instansi' => 'Dinas Kelautan & Perikanan Prov. Sumsel',
            'alamat_instansi' => 'Tempat.',
        ])->assertRedirect();
        $this->assertSame('Budi Santoso Revisi', $suratMagang->fresh()->nama);

        $this->actingAs($admin)->get("/admin/surat-pengantar/{$suratMagang->id}/cetak")
            ->assertOk()
            ->assertSee('Permohonan Kuliah Kerja Lapangan (KKL) / Magang')
            ->assertSee('Budi Santoso Revisi')
            ->assertSee('Wakil Rektor I');
    }

    public function test_admin_bisa_hapus_akun_mahasiswa(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $mhs = User::factory()->create(['name' => 'Mahasiswa Akan Dihapus', 'role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $p = $mhs->pendaftarans()->create($this->dataForm(['prodi_id' => $prodi->id]));

        // Tidak bisa menghapus akun non-mahasiswa lewat endpoint ini
        $this->actingAs($superadmin)->delete("/admin/mahasiswa/{$kaprodi->id}")->assertForbidden();

        // Hapus akun mahasiswa -> akun & pendaftarannya ikut terhapus
        $this->actingAs($superadmin)->from('/admin/mahasiswa')->delete("/admin/mahasiswa/{$mhs->id}")
            ->assertRedirect('/admin/mahasiswa');

        $this->assertDatabaseMissing('users', ['id' => $mhs->id]);
        $this->assertDatabaseMissing('pendaftarans', ['id' => $p->id]);
    }

    public function test_chat_antar_akun_dan_auto_baca(): void
    {
        $admin = User::where('role', 'admin')->first();
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $mhs = User::factory()->create(['name' => 'Rafi Chat', 'role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        // Mahasiswa membuka /chat dan melihat kontak Admin
        $this->actingAs($mhs)->get('/chat')
            ->assertOk()
            ->assertSee('Ruang Chat SISEMA')
            ->assertSee($admin->name);

        // Mahasiswa mengirim pesan ke Admin
        $this->actingAs($mhs)->postJson("/chat/{$admin->id}", [
            'isi' => 'Permisi admin, berkas saya sudah diunggah.',
        ])->assertOk()->assertJsonPath('pesan.isi', 'Permisi admin, berkas saya sudah diunggah.');

        $pesan = \App\Models\Pesan::first();
        $this->assertNotNull($pesan);
        $this->assertNull($pesan->dibaca_pada);

        // Admin membuka percakapan -> pesan otomatis ditandai dibaca, lalu Admin membalas
        $this->actingAs($admin)->get("/chat?dengan={$mhs->id}")
            ->assertOk()
            ->assertSee('Permisi admin, berkas saya sudah diunggah.');

        $this->assertNotNull($pesan->fresh()->dibaca_pada);

        $this->actingAs($admin)->getJson("/chat/{$mhs->id}/pesan")
            ->assertOk()
            ->assertJsonCount(1, 'pesans');

        $this->actingAs($admin)->post("/chat/{$mhs->id}", [
            'isi' => 'Baik, sedang kami periksa.',
        ])->assertRedirect(route('chat.index', ['dengan' => $mhs->id]));

        $this->actingAs($mhs)->get("/chat?dengan={$admin->id}")
            ->assertOk()
            ->assertSee('Baik, sedang kami periksa.');
    }

    public function test_dokumen_pasca_seminar_lembar_perbaikan_dan_kelengkapan(): void
    {
        Storage::fake('local');
        Notification::fake();

        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $dosens = Dosen::where('prodi_id', $prodi->id)->take(2)->get();
        $pembimbing = $dosens[0];
        $penguji = $dosens[1];

        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $akunPembimbing = User::factory()->create([
            'role' => 'dosen',
            'prodi_id' => $prodi->id,
            'dosen_id' => $pembimbing->id,
            'email_verified_at' => now(),
        ]);
        $mhs = User::factory()->create([
            'role' => 'mahasiswa',
            'prodi_id' => $prodi->id,
            'email_verified_at' => now(),
        ]);
        $mhsLain = User::factory()->create([
            'role' => 'mahasiswa',
            'prodi_id' => $prodi->id,
            'email_verified_at' => now(),
        ]);

        $p = $mhs->pendaftarans()->create($this->dataForm([
            'nama' => 'Budi Pasca Seminar',
            'nim' => '2455201099',
            'dosen_pembimbing_id' => $pembimbing->id,
        ]) + [
            'status' => 'terjadwal',
            'dosen_penguji_id' => $penguji->id,
            'tanggal_ujian' => '2026-12-22',
            'jam_ujian' => '09:00:00',
            'ruang' => 'RK 101',
            'dokumen_jadwal' => 1,
        ]);

        // Mahasiswa lain tidak boleh mengakses
        $this->actingAs($mhsLain)->get("/pasca-seminar/{$p->id}")->assertForbidden();

        // Pembimbing mengunggah Lembar Perbaikan
        $this->actingAs($akunPembimbing)->from("/pasca-seminar/{$p->id}")->post("/pasca-seminar/{$p->id}", [
            'judul_dokumen' => 'Lembar Perbaikan',
            'catatan' => 'Perbaiki daftar pustaka dan bab 3.',
            'file' => UploadedFile::fake()->create('lembar-perbaikan.pdf', 120, 'application/pdf'),
        ])->assertRedirect("/pasca-seminar/{$p->id}");

        $dokPetugas = \App\Models\DokumenPascaSeminar::where('kategori', 'dari_petugas')->first();
        $this->assertNotNull($dokPetugas);
        $this->assertSame('pembimbing', $dokPetugas->peran_pengunggah);
        Storage::disk('local')->assertExists($dokPetugas->path);
        Notification::assertSentTo($mhs, NotifikasiPetugas::class);

        // Kaprodi juga bisa melihat dan mengunggah dokumen
        $this->actingAs($kaprodi)->from("/pasca-seminar/{$p->id}")->post("/pasca-seminar/{$p->id}", [
            'judul_dokumen' => 'Lembar Pengesahan',
            'file' => UploadedFile::fake()->create('pengesahan.pdf', 100, 'application/pdf'),
        ])->assertRedirect("/pasca-seminar/{$p->id}");

        // Mahasiswa melihat lembar perbaikan dari pembimbing/kaprodi dan mengunduhnya
        $this->actingAs($mhs)->get("/pasca-seminar/{$p->id}")
            ->assertOk()
            ->assertSee('Lembar Perbaikan')
            ->assertSee('Perbaiki daftar pustaka dan bab 3.')
            ->assertSee('Lembar Pengesahan');

        $this->actingAs($mhs)->get("/pasca-seminar/file/{$dokPetugas->id}")->assertOk();

        // Mahasiswa tidak bisa menghapus dokumen milik pembimbing
        $this->actingAs($mhs)->delete("/pasca-seminar/file/{$dokPetugas->id}")->assertForbidden();

        // Mahasiswa mengunggah kelengkapan pasca-seminar
        $this->actingAs($mhs)->from("/pasca-seminar/{$p->id}")->post("/pasca-seminar/{$p->id}", [
            'judul_dokumen' => 'Laporan Hasil Perbaikan (Revisi Final)',
            'catatan' => 'Sudah direvisi sesuai arahan.',
            'file' => UploadedFile::fake()->create('revisi-final.pdf', 250, 'application/pdf'),
        ])->assertRedirect("/pasca-seminar/{$p->id}");

        $dokMhs = \App\Models\DokumenPascaSeminar::where('kategori', 'kelengkapan_mahasiswa')->first();
        $this->assertNotNull($dokMhs);
        $this->assertSame('mahasiswa', $dokMhs->peran_pengunggah);
        Storage::disk('local')->assertExists($dokMhs->path);
        Notification::assertSentTo($akunPembimbing, NotifikasiPetugas::class);
        Notification::assertSentTo($kaprodi, NotifikasiPetugas::class);

        // Pembimbing melihat kelengkapan yang diunggah mahasiswa
        $this->actingAs($akunPembimbing)->get("/pasca-seminar/{$p->id}")
            ->assertOk()
            ->assertSee('Laporan Hasil Perbaikan (Revisi Final)');

        // Mahasiswa bisa menghapus dokumen kelengkapannya sendiri
        $oldMhsPath = $dokMhs->path;
        $this->actingAs($mhs)->from("/pasca-seminar/{$p->id}")->delete("/pasca-seminar/file/{$dokMhs->id}")
            ->assertRedirect("/pasca-seminar/{$p->id}");
        $this->assertDatabaseMissing('dokumen_pasca_seminars', ['id' => $dokMhs->id]);
        Storage::disk('local')->assertMissing($oldMhsPath);
    }

    public function test_mahasiswa_chat_admin_kaprodi_pembimbing_dan_balas_kaprodi(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $pembimbing = Dosen::where('prodi_id', $prodi->id)->first();
        $admin = User::where('role', 'admin')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $akunPembimbing = User::factory()->create([
            'role' => 'dosen',
            'prodi_id' => $prodi->id,
            'dosen_id' => $pembimbing->id,
            'email_verified_at' => now(),
        ]);
        $mhs = User::factory()->create([
            'role' => 'mahasiswa',
            'prodi_id' => $prodi->id,
            'email_verified_at' => now(),
        ]);

        $mhs->pendaftarans()->create($this->dataForm([
            'nama' => 'Mahasiswa Chat',
            'nim' => '2455201088',
            'dosen_pembimbing_id' => $pembimbing->id,
        ]));

        // Mahasiswa melihat Admin, Kaprodi, dan Pembimbing di daftar kontak
        $this->actingAs($mhs)->get('/chat')
            ->assertOk()
            ->assertSee($admin->name)
            ->assertSee($kaprodi->name)
            ->assertSee($akunPembimbing->name);

        // Kaprodi mengirim pesan ke Mahasiswa, lalu Mahasiswa membalas
        $this->actingAs($kaprodi)->postJson("/chat/{$mhs->id}", [
            'isi' => 'Halo, silakan cek jadwal seminar Anda.',
        ])->assertOk();

        $this->actingAs($mhs)->get("/chat?dengan={$kaprodi->id}")
            ->assertOk()
            ->assertSee('Halo, silakan cek jadwal seminar Anda.');

        $this->actingAs($mhs)->postJson("/chat/{$kaprodi->id}", [
            'isi' => 'Baik Pak/Bu Kaprodi, terima kasih.',
        ])->assertOk()->assertJsonPath('pesan.isi', 'Baik Pak/Bu Kaprodi, terima kasih.');
    }

    public function test_mahasiswa_ubah_password(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $mhs = User::factory()->create([
            'role' => 'mahasiswa',
            'prodi_id' => $prodi->id,
            'password' => 'passwordlama123',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($mhs)->get('/mahasiswa/password')
            ->assertOk()
            ->assertSee('Ubah Password Akun');

        // Gagal jika password lama salah
        $this->actingAs($mhs)->from('/mahasiswa/password')->post('/mahasiswa/password', [
            'current_password' => 'salah123',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertSessionHasErrors('current_password');

        // Berhasil jika password lama benar
        $this->actingAs($mhs)->from('/mahasiswa/password')->post('/mahasiswa/password', [
            'current_password' => 'passwordlama123',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertRedirect('/mahasiswa/password')->assertSessionHas('ok');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('passwordbaru123', $mhs->fresh()->password));
    }

    public function test_dosen_dan_kaprodi_ubah_password(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $dosen = User::factory()->create([
            'role' => 'dosen',
            'prodi_id' => $prodi->id,
            'password' => 'dosenlama123',
            'email_verified_at' => now(),
        ]);
        $kaprodi = User::factory()->create([
            'role' => 'kaprodi',
            'prodi_id' => $prodi->id,
            'password' => 'kaprodilama123',
            'email_verified_at' => now(),
        ]);

        // Sidebar dosen & kaprodi menampilkan menu Ubah Password
        $this->actingAs($dosen)->get('/dosen')->assertOk()->assertSee('/akun/password');
        $this->actingAs($kaprodi)->get('/kaprodi')->assertOk()->assertSee('/akun/password');

        // Dosen berhasil ubah password
        $this->actingAs($dosen)->from('/akun/password')->post('/akun/password', [
            'current_password' => 'dosenlama123',
            'password' => 'dosenbaru123',
            'password_confirmation' => 'dosenbaru123',
        ])->assertRedirect('/akun/password')->assertSessionHas('ok');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('dosenbaru123', $dosen->fresh()->password));

        // Kaprodi berhasil ubah password
        $this->actingAs($kaprodi)->from('/akun/password')->post('/akun/password', [
            'current_password' => 'kaprodilama123',
            'password' => 'kaprodibaru123',
            'password_confirmation' => 'kaprodibaru123',
        ])->assertRedirect('/akun/password')->assertSessionHas('ok');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('kaprodibaru123', $kaprodi->fresh()->password));
    }

    public function test_mahasiswa_dosen_kaprodi_update_foto_profil(): void
    {
        Storage::fake('local');

        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $dosen = User::factory()->create(['role' => 'dosen', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        foreach ([$mhs, $dosen, $kaprodi] as $akun) {
            $asal = $akun->isRole('mahasiswa') ? '/mahasiswa/password' : '/akun/password';

            $this->actingAs($akun)->from($asal)->post('/akun/foto', [
                'foto' => UploadedFile::fake()->image('profil.jpg', 300, 300),
            ])->assertRedirect($asal)->assertSessionHas('ok');

            $akun->refresh();
            $this->assertNotNull($akun->foto_path);
            Storage::disk('local')->assertExists($akun->foto_path);
            $this->actingAs($akun)->get("/akun/foto/{$akun->id}")->assertOk();

            $oldPath = $akun->foto_path;
            $this->actingAs($akun)->from($asal)->delete('/akun/foto')
                ->assertRedirect($asal)
                ->assertSessionHas('ok');

            $this->assertNull($akun->fresh()->foto_path);
            Storage::disk('local')->assertMissing($oldPath);
        }
    }

    public function test_kaprodi_penjadwalan_pengelompokan_sesuai_jenis(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $dosens = Dosen::where('prodi_id', $prodi->id)->take(2)->get();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $mhs1 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $mhs2 = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        $mhs1->pendaftarans()->create($this->dataForm([
            'nama' => 'Peserta KKL',
            'nim' => '240101',
            'jenis' => 'KKL',
            'dosen_pembimbing_id' => $dosens[0]->id,
        ]) + ['status' => 'terverifikasi']);

        $mhs2->pendaftarans()->create($this->dataForm([
            'nama' => 'Peserta Proposal',
            'nim' => '240102',
            'jenis' => 'Proposal Skripsi',
            'dosen_pembimbing_id' => $dosens[0]->id,
            'dosen_pembimbing_2_id' => $dosens[1]->id,
        ]) + ['status' => 'terverifikasi']);

        // Default tampilan dikelompokkan sesuai jenis
        $this->actingAs($kaprodi)->get('/kaprodi')
            ->assertOk()
            ->assertSee('KKL (1)')
            ->assertSee('Proposal Skripsi (1)')
            ->assertSee('Peserta KKL')
            ->assertSee('Peserta Proposal');

        // Filter khusus jenis Proposal Skripsi
        $this->actingAs($kaprodi)->get('/kaprodi?jenis=Proposal+Skripsi')
            ->assertOk()
            ->assertSee('Peserta Proposal')
            ->assertDontSee('Peserta KKL');
    }

    public function test_chat_upload_gambar_file_dan_suara(): void
    {
        Storage::fake('local');

        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);
        $orangLain = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        // 1. Kirim gambar
        $this->actingAs($mhs)->postJson("/chat/{$kaprodi->id}", [
            'isi' => 'Ini foto revisinya',
            'lampiran' => UploadedFile::fake()->image('revisi.png', 200, 200),
        ])->assertOk()
            ->assertJsonPath('pesan.lampiran_tipe', 'gambar')
            ->assertJsonPath('pesan.lampiran_nama', 'revisi.png');

        // 2. Kirim file dokumen tanpa teks
        $this->actingAs($mhs)->postJson("/chat/{$kaprodi->id}", [
            'lampiran' => UploadedFile::fake()->create('laporan.pdf', 150, 'application/pdf'),
        ])->assertOk()
            ->assertJsonPath('pesan.lampiran_tipe', 'file')
            ->assertJsonPath('pesan.lampiran_nama', 'laporan.pdf');

        // 3. Kirim pesan suara
        $this->actingAs($kaprodi)->postJson("/chat/{$mhs->id}", [
            'lampiran' => UploadedFile::fake()->create('pesan-suara.mp3', 80, 'audio/mpeg'),
            'lampiran_tipe' => 'suara',
        ])->assertOk()
            ->assertJsonPath('pesan.lampiran_tipe', 'suara');

        $pesanGambar = \App\Models\Pesan::where('lampiran_tipe', 'gambar')->first();
        Storage::disk('local')->assertExists($pesanGambar->lampiran_path);

        // Pengirim & penerima bisa akses; pihak ketiga ditolak
        $this->actingAs($kaprodi)->get("/chat/lampiran/{$pesanGambar->id}")->assertOk();
        $this->actingAs($orangLain)->get("/chat/lampiran/{$pesanGambar->id}")->assertForbidden();

        // Tampil di halaman chat
        $this->actingAs($kaprodi)->get("/chat?dengan={$mhs->id}")
            ->assertOk()
            ->assertSee('revisi.png')
            ->assertSee('laporan.pdf')
            ->assertSee('<audio controls', false);
    }

    public function test_admin_tambah_ubah_hapus_jenis_surat(): void
    {
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $admin = User::where('role', 'admin')->first();
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        // 1. Admin menambah jenis surat baru
        $this->actingAs($admin)->from('/admin/surat-pengantar')->post('/admin/surat-pengantar/jenis', [
            'kode' => 'Observasi',
            'label' => 'Surat Pengantar Observasi Awal',
            'pakai_judul' => '1',
            'pakai_tanggal' => '1',
        ])->assertRedirect('/admin/surat-pengantar')->assertSessionHas('ok');

        // Mahasiswa melihat pilihan jenis surat baru dan bisa mengajukan
        $this->actingAs($mhs)->get('/mahasiswa/surat-pengantar')
            ->assertOk()
            ->assertSee('Surat Pengantar Observasi Awal');

        $this->actingAs($mhs)->post('/mahasiswa/surat-pengantar', [
            'jenis' => 'Observasi',
            'nama' => $mhs->name,
            'nim' => '2455201055',
            'semester' => 6,
            'kepada' => 'Kepala Dinas',
            'instansi' => 'Dinas Pendidikan',
            'alamat_instansi' => 'Jl. Sudirman',
            'judul' => 'Observasi Sistem Informasi Sekolah',
        ])->assertRedirect('/mahasiswa/surat-pengantar')->assertSessionHas('ok');

        // 2. Admin mengubah nama jenis surat -> data pengajuan ikut ter-update
        $this->actingAs($admin)->from('/admin/surat-pengantar')->patch('/admin/surat-pengantar/jenis', [
            'kode_lama' => 'Observasi',
            'kode' => 'Observasi Lapangan',
            'label' => 'Surat Pengantar Observasi Lapangan',
            'pakai_judul' => '1',
            'pakai_tanggal' => '0',
        ])->assertRedirect('/admin/surat-pengantar')->assertSessionHas('ok');

        $this->assertDatabaseHas('surat_pengantars', [
            'nim' => '2455201055',
            'jenis' => 'Observasi Lapangan',
        ]);

        // 3. Admin menghapus jenis surat
        $this->actingAs($admin)->from('/admin/surat-pengantar')->delete('/admin/surat-pengantar/jenis', [
            'kode' => 'Observasi Lapangan',
        ])->assertRedirect('/admin/surat-pengantar')->assertSessionHas('ok');

        $this->assertArrayNotHasKey('Observasi Lapangan', \App\Models\SuratPengantar::daftarJenis());
    }

    public function test_admin_tambah_ubah_hapus_jenis_pendaftaran_seminar(): void
    {
        Storage::fake('local');

        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $admin = User::where('role', 'admin')->first();
        $dosens = Dosen::where('prodi_id', $prodi->id)->take(2)->get();
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        // 1. Admin menambah jenis seminar baru
        $this->actingAs($admin)->from('/admin')->post('/admin/jenis-seminar', [
            'nama' => 'Seminar Hasil',
            'dua_pembimbing' => '1',
            'berkas_unggah_teks' => "File persetujuan Seminar Hasil\nFile draft Seminar Hasil",
        ])->assertRedirect('/admin')->assertSessionHas('ok');

        // Mahasiswa melihat pilihan jenis baru dan bisa mendaftar
        $this->actingAs($mhs)->get('/mahasiswa')
            ->assertOk()
            ->assertSee('Seminar Hasil');

        $this->actingAs($mhs)->post('/mahasiswa/pendaftaran', $this->dataForm([
            'jenis' => 'Seminar Hasil',
            'dosen_pembimbing_id' => $dosens[0]->id,
            'dosen_pembimbing_2_id' => $dosens[1]->id,
        ]))->assertRedirect('/mahasiswa')->assertSessionHas('ok');

        // 2. Admin mengubah nama jenis seminar -> pendaftaran lama ikut ter-update
        $this->actingAs($admin)->from('/admin')->patch('/admin/jenis-seminar', [
            'nama_lama' => 'Seminar Hasil',
            'nama' => 'Kolokium',
            'dua_pembimbing' => '1',
            'berkas_unggah_teks' => "File persetujuan Kolokium\nFile draft Kolokium",
        ])->assertRedirect('/admin')->assertSessionHas('ok');

        $this->assertDatabaseHas('pendaftarans', [
            'user_id' => $mhs->id,
            'jenis' => 'Kolokium',
        ]);

        // 3. Admin menghapus jenis seminar
        $this->actingAs($admin)->from('/admin')->delete('/admin/jenis-seminar', [
            'nama' => 'Kolokium',
        ])->assertRedirect('/admin')->assertSessionHas('ok');

        $this->assertNotContains('Kolokium', \App\Models\Pendaftaran::daftarJenis());
    }

    public function test_superadmin_dan_pemisahan_hak_akses_admin(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();
        $admin = User::where('role', 'admin')->first();

        $this->assertNotNull($superadmin);
        $this->assertSame('admin.mahasiswa', $superadmin->homeRoute());

        // Superadmin dapat mengakses Daftar Mahasiswa, Daftar Ruangan, Akun Petugas & Dosen, dan Pengaturan Email
        $this->actingAs($superadmin)->get('/admin/mahasiswa')->assertOk();
        $this->actingAs($superadmin)->get('/admin/ruangan')->assertOk();
        $this->actingAs($superadmin)->get('/admin/pengguna')->assertOk();
        $this->actingAs($superadmin)->get('/admin/pengaturan')->assertOk();

        // Admin biasa tidak dapat mengakses menu khusus Superadmin (Ruangan & Pengaturan Email)
        $this->actingAs($admin)->get('/admin/ruangan')->assertForbidden();
        $this->actingAs($admin)->get('/admin/pengaturan')->assertForbidden();

        // Admin tetap dapat mengakses Verifikasi Berkas, Surat Pengantar, Tanggal Penting, Daftar Mahasiswa & Akun Petugas/Dosen
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/surat-pengantar')->assertOk();
        $this->actingAs($admin)->get('/admin/informasi')->assertOk();
        $this->actingAs($admin)->get('/admin/mahasiswa')->assertOk();
        $this->actingAs($admin)->get('/admin/pengguna')->assertOk();
    }

    public function test_superadmin_lihat_lokasi_pengguna_terakhir(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();
        $admin = User::where('role', 'admin')->first();
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $mhs = User::factory()->create([
            'name' => 'Mahasiswa Terlacak',
            'role' => 'mahasiswa',
            'prodi_id' => $prodi->id,
            'email_verified_at' => now(),
        ]);

        // Mahasiswa mengakses aplikasi -> aktivitas & IP otomatis tercatat
        $this->actingAs($mhs)
            ->withServerVariables(['REMOTE_ADDR' => '103.10.10.5', 'HTTP_USER_AGENT' => 'Mozilla/5.0 Android'])
            ->get('/mahasiswa')
            ->assertOk();

        $mhs->refresh();
        $this->assertNotNull($mhs->last_seen_at);
        $this->assertSame('103.10.10.5', $mhs->last_ip);
        $this->assertStringContainsString('Android', (string) $mhs->last_user_agent);

        // Simpan koordinat GPS perangkat
        $this->actingAs($mhs)->postJson('/akun/lokasi', [
            'lat' => -2.9760735,
            'lng' => 104.7754307,
        ])->assertOk();

        // Admin biasa tidak boleh mengakses /admin/lokasi-pengguna
        $this->actingAs($admin)->get('/admin/lokasi-pengguna')->assertForbidden();

        // Superadmin dapat melihat halaman lokasi pengguna & link Maps
        $this->actingAs($superadmin)->get('/admin/lokasi-pengguna')
            ->assertOk()
            ->assertSee('Mahasiswa Terlacak')
            ->assertSee('103.10.10.5')
            ->assertSee('Buka Maps');

        // Superadmin cek lokasi IP
        \Illuminate\Support\Facades\Http::fake([
            'ip-api.com/*' => \Illuminate\Support\Facades\Http::response([
                'status' => 'success',
                'city' => 'Palembang',
                'regionName' => 'South Sumatra',
                'country' => 'Indonesia',
                'lat' => -2.99,
                'lon' => 104.75,
                'isp' => 'Telkom Indonesia',
            ]),
        ]);

        $this->actingAs($superadmin)->from('/admin/lokasi-pengguna')->post("/admin/lokasi-pengguna/{$mhs->id}/cek-ip")
            ->assertRedirect('/admin/lokasi-pengguna')
            ->assertSessionHas('ok');

        $this->assertStringContainsString('Palembang', (string) $mhs->fresh()->last_location_label);
    }

    public function test_superadmin_bisa_akses_semua_akun_dan_kembali(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();
        $admin = User::where('role', 'admin')->first();
        $prodi = Prodi::where('nama', 'Ilmu Komputer (S1)')->first();
        $kaprodi = User::where('role', 'kaprodi')->where('prodi_id', $prodi->id)->first();
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id, 'email_verified_at' => now()]);

        // Admin biasa tidak boleh mengakses endpoint impersonasi
        $this->actingAs($admin)->post("/admin/akses-akun/{$kaprodi->id}")->assertForbidden();

        // Superadmin masuk ke akun Kaprodi -> otomatis login sebagai Kaprodi
        $this->actingAs($superadmin)->post("/admin/akses-akun/{$kaprodi->id}")
            ->assertRedirect(route('kaprodi.index'));
        $this->assertAuthenticatedAs($kaprodi);
        $this->get('/kaprodi')->assertOk()->assertSee('Kembali ke Superadmin');

        // Kembali ke akun Superadmin
        $this->post('/akun/kembali-superadmin')
            ->assertRedirect('/admin/pengguna');
        $this->assertAuthenticatedAs($superadmin);

        // Superadmin masuk ke akun Mahasiswa -> lalu kembali ke Daftar Mahasiswa
        $this->post("/admin/akses-akun/{$mhs->id}")
            ->assertRedirect(route('mahasiswa.index'));
        $this->assertAuthenticatedAs($mhs);
        $this->post('/akun/kembali-superadmin')
            ->assertRedirect('/admin/mahasiswa');
        $this->assertAuthenticatedAs($superadmin);
    }
}
