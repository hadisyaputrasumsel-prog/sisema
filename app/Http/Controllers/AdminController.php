<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Pendaftaran;
use App\Models\Prodi;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NotifikasiPetugas;
use App\Notifications\StatusPendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'menunggu');
        $periode = $request->query('periode', '');
        $prodiId = $request->query('prodi_id', '');
        $jenis = (string) ($request->query('jenis') ?? '');
        $ba = $request->query('ba', '');
        $q = Pendaftaran::with(['prodi', 'pembimbing', 'beritaAcaraOleh'])->latest('updated_at');
        if ($status === 'terjadwal') {
            $q->where('status', 'terjadwal')->whereNotNull('dokumen_jadwal');
        } elseif ($status === 'terverifikasi') {
            $q->where(fn ($w) => $w->where('status', 'terverifikasi')
                ->orWhere(fn ($s) => $s->where('status', 'terjadwal')->whereNull('dokumen_jadwal')));
        } elseif ($status !== 'semua') {
            $q->where('status', $status);
        }
        if ($periode !== '') {
            $q->where('periode', $periode);
        }
        if ($prodiId !== '') {
            $q->where('prodi_id', $prodiId);
        }
        if ($jenis !== '') {
            $q->where('jenis', $jenis);
        }
        if ($ba === 'sudah') {
            $q->whereNotNull('hasil_status');
        } elseif ($ba === 'belum') {
            $q->whereNull('hasil_status');
        }
        if ($cari = $request->query('cari')) {
            $q->where(fn ($w) => $w->where('nama', 'like', "%$cari%")->orWhere('nim', 'like', "%$cari%"));
        }

        $jumlahQuery = Pendaftaran::query();
        if ($periode !== '') {
            $jumlahQuery->where('periode', $periode);
        }
        if ($prodiId !== '') {
            $jumlahQuery->where('prodi_id', $prodiId);
        }
        if ($jenis !== '') {
            $jumlahQuery->where('jenis', $jenis);
        }

        $periodeAktif = Setting::periodeAktif();
        $periodes = Pendaftaran::distinct()->orderByDesc('periode')->pluck('periode');
        if (! $periodes->contains($periodeAktif)) {
            $periodes = $periodes->prepend($periodeAktif);
        }

        $jumlah = (clone $jumlahQuery)->selectRaw("CASE WHEN status = 'terjadwal' AND dokumen_jadwal IS NULL THEN 'terverifikasi' ELSE status END as st, count(*) as n")
            ->groupBy('st')
            ->pluck('n', 'st');

        return view('admin.index', [
            'list' => $q->paginate(20)->withQueryString(),
            'status' => $status,
            'periode' => $periode,
            'prodiId' => $prodiId,
            'jenis' => $jenis,
            'jenisList' => Pendaftaran::daftarJenis(),
            'prodis' => Prodi::orderBy('nama')->get(),
            'ba' => $ba,
            'periodeAktif' => $periodeAktif,
            'periodes' => $periodes,
            'jumlah' => $jumlah,
        ]);
    }

    public function simpanPeriode(Request $request)
    {
        $data = $request->validate([
            'periode_aktif' => ['required', 'string', 'max:50'],
        ], [], ['periode_aktif' => 'periode aktif']);

        Setting::setValue('periode_aktif', trim($data['periode_aktif']));

        return back()->with('ok', 'Periode aktif berhasil diubah menjadi '.trim($data['periode_aktif']).'.');
    }

    public function tambahJenisSeminar(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80'],
            'dua_pembimbing' => ['nullable', 'boolean'],
            'berkas_unggah_teks' => ['nullable', 'string', 'max:2000'],
        ], [], ['nama' => 'nama jenis seminar']);

        $nama = trim($data['nama']);
        $jenis = Setting::jenisSeminar();
        if (isset($jenis[$nama])) {
            return back()->withErrors(['nama' => 'Jenis pendaftaran seminar "'.$nama.'" sudah ada.']);
        }

        $unggah = preg_split('/\r\n|\r|\n/', (string) ($data['berkas_unggah_teks'] ?? '')) ?: [];
        $jenis[$nama] = [
            'nama' => $nama,
            'dua_pembimbing' => $request->boolean('dua_pembimbing'),
            'berkas_unggah' => $unggah,
            'berkas_fisik' => [],
        ];
        Setting::simpanJenisSeminar($jenis);

        return back()->with('ok', 'Jenis pendaftaran seminar "'.$nama.'" berhasil ditambahkan.');
    }

    public function ubahJenisSeminar(Request $request)
    {
        $data = $request->validate([
            'nama_lama' => ['required', 'string', 'max:80'],
            'nama' => ['required', 'string', 'max:80'],
            'dua_pembimbing' => ['nullable', 'boolean'],
            'berkas_unggah_teks' => ['nullable', 'string', 'max:2000'],
        ], [], ['nama' => 'nama jenis seminar']);

        $namaLama = trim($data['nama_lama']);
        $namaBaru = trim($data['nama']);
        $jenis = Setting::jenisSeminar();

        if (! isset($jenis[$namaLama])) {
            return back()->withErrors(['nama' => 'Jenis seminar yang akan diubah tidak ditemukan.']);
        }
        if ($namaBaru !== $namaLama && isset($jenis[$namaBaru])) {
            return back()->withErrors(['nama' => 'Jenis pendaftaran seminar "'.$namaBaru.'" sudah digunakan.']);
        }

        $unggah = preg_split('/\r\n|\r|\n/', (string) ($data['berkas_unggah_teks'] ?? '')) ?: [];
        $hasil = [];
        foreach ($jenis as $k => $item) {
            if ($k === $namaLama) {
                $hasil[$namaBaru] = [
                    'nama' => $namaBaru,
                    'dua_pembimbing' => $request->boolean('dua_pembimbing'),
                    'berkas_unggah' => ! empty(array_filter(array_map('trim', $unggah))) ? $unggah : ($item['berkas_unggah'] ?? []),
                    'berkas_fisik' => $namaBaru === $namaLama ? ($item['berkas_fisik'] ?? []) : [],
                ];
            } else {
                $hasil[$k] = $item;
            }
        }
        Setting::simpanJenisSeminar($hasil);

        if ($namaBaru !== $namaLama) {
            Pendaftaran::where('jenis', $namaLama)->update(['jenis' => $namaBaru]);
        }

        return back()->with('ok', 'Jenis pendaftaran seminar berhasil diperbarui.');
    }

    public function hapusJenisSeminar(Request $request)
    {
        $data = $request->validate(['nama' => ['required', 'string', 'max:80']]);
        $nama = trim($data['nama']);
        $jenis = Setting::jenisSeminar();

        if (count($jenis) <= 1) {
            return back()->withErrors(['nama' => 'Minimal harus ada 1 jenis pendaftaran seminar yang aktif.']);
        }

        unset($jenis[$nama]);
        Setting::simpanJenisSeminar($jenis);

        return back()->with('ok', 'Jenis pendaftaran seminar "'.$nama.'" berhasil dihapus.');
    }

    public function show(Pendaftaran $pendaftaran)
    {
        return view('admin.show', ['p' => $pendaftaran->load(['prodi', 'pembimbing.prodi', 'pembimbing2.prodi', 'penguji', 'verifikator'])]);
    }

    public function verifikasi(Request $request, Pendaftaran $pendaftaran)
    {
        abort_unless(in_array($pendaftaran->status, ['menunggu', 'dikembalikan']), 422);

        $n = count(Pendaftaran::berkasUntuk($pendaftaran->jenis));
        $request->validate([
            'ceklist' => ['required', 'array', "size:$n"],
            'ceklist.*' => ['accepted'],
        ], [
            'ceklist.required' => 'Semua berkas harus dicentang sebelum diverifikasi.',
            'ceklist.size' => 'Semua berkas harus dicentang sebelum diverifikasi.',
            'ceklist.*.accepted' => 'Semua berkas harus dicentang sebelum diverifikasi.',
        ]);

        $pendaftaran->update([
            'ceklist' => array_fill(0, $n, true),
            'status' => 'terverifikasi',
            'catatan' => null,
            'verifikator_id' => $request->user()->id,
            'diverifikasi_pada' => now(),
        ]);
        $pendaftaran->user->notify(new StatusPendaftaran($pendaftaran));

        try {
            $kaprodis = User::where('role', 'kaprodi')
                ->where(fn ($q) => $q->where('prodi_id', $pendaftaran->prodi_id)->orWhereNull('prodi_id'))
                ->get();
            Notification::send($kaprodis, new NotifikasiPetugas($pendaftaran->fresh(['prodi', 'pembimbing']), 'siap_jadwal'));
        } catch (\Throwable $e) {
            report($e);
        }

        $tujuan = $request->input('asal') === 'mahasiswa' ? route('admin.mahasiswa') : route('admin.index');

        return redirect($tujuan)->with('ok', 'Berkas terverifikasi. Data '.$pendaftaran->nama.' sudah diteruskan ke Kaprodi.');
    }

    public function kembalikan(Request $request, Pendaftaran $pendaftaran)
    {
        abort_unless(in_array($pendaftaran->status, ['menunggu', 'dikembalikan']), 422);

        $request->validate(['catatan' => ['required', 'string', 'max:1000']], ['catatan.required' => 'Tulis catatan berkas apa yang kurang.']);

        $ceklist = [];
        foreach (array_keys(Pendaftaran::berkasUntuk($pendaftaran->jenis)) as $i) {
            $ceklist[$i] = (bool) $request->input("ceklist.$i");
        }

        $pendaftaran->update(['ceklist' => $ceklist, 'status' => 'dikembalikan', 'catatan' => $request->catatan]);
        $pendaftaran->user->notify(new StatusPendaftaran($pendaftaran));

        try {
            $kaprodis = User::where('role', 'kaprodi')
                ->where(fn ($q) => $q->where('prodi_id', $pendaftaran->prodi_id)->orWhereNull('prodi_id'))
                ->get();
            Notification::send($kaprodis, new NotifikasiPetugas($pendaftaran->fresh(['prodi', 'pembimbing']), 'siap_jadwal'));
        } catch (\Throwable $e) {
            report($e);
        }

        $tujuan = $request->input('asal') === 'mahasiswa' ? route('admin.mahasiswa') : route('admin.index');

        return redirect($tujuan)->with('ok', 'Pendaftaran dikembalikan ke mahasiswa dengan catatan.');
    }

    public function cetak(Request $request, Pendaftaran $pendaftaran)
    {
        if ($request->user()->isRole('kaprodi')) {
            abort_unless(in_array($pendaftaran->status, ['terverifikasi', 'terjadwal']), 404);
            $prodi = $request->user()->prodi_id;
            abort_if($prodi && $pendaftaran->prodi_id !== $prodi, 403);
        }

        return view('cetak.checklist', ['p' => $pendaftaran->load(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'verifikator'])]);
    }

    // ---------- Kelola akun admin, kaprodi & dosen ----------
    public function pengguna(Request $request)
    {
        $prodiId = $request->query('prodi_id', '');
        $role = $request->query('role', '');

        $roles = $request->user()->isRole('superadmin')
            ? ['superadmin', 'admin', 'kaprodi', 'dosen']
            : ['admin', 'kaprodi', 'dosen'];
        $q = User::whereIn('role', $roles)
            ->with(['prodi', 'dosen.prodi'])
            ->when($prodiId !== '', fn ($w) => $w->where('prodi_id', $prodiId))
            ->when($role !== '', fn ($w) => $w->where('role', $role))
            ->orderBy('role')
            ->orderBy('name');

        $semuaDosen = Dosen::with(['prodi', 'user'])
            ->leftJoin('prodis', 'prodis.id', '=', 'dosens.prodi_id')
            ->select('dosens.*')
            ->when($prodiId !== '', fn ($w) => $w->where('dosens.prodi_id', $prodiId))
            ->orderByDesc('dosens.aktif')
            ->orderBy('prodis.nama')
            ->orderBy('dosens.nama')
            ->get();

        $kaprodiUsers = User::where('role', 'kaprodi')->get();

        return view('admin.pengguna', [
            'users' => $q->get(),
            'prodiId' => $prodiId,
            'role' => $role,
            'prodis' => Prodi::orderBy('nama')->get(),
            'dosens' => Dosen::with('prodi')->aktif()->get(),
            'semuaDosen' => $semuaDosen,
            'kaprodiUsers' => $kaprodiUsers,
        ]);
    }

    public function tambahPengguna(Request $request)
    {
        $allowedRoles = $request->user()->isRole('superadmin')
            ? ['superadmin', 'admin', 'kaprodi', 'dosen']
            : ['admin', 'kaprodi', 'dosen'];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::in($allowedRoles)],
            'prodi_id' => ['nullable', 'required_if:role,kaprodi', 'exists:prodis,id'],
            'dosen_id' => ['nullable', 'required_if:role,dosen', 'exists:dosens,id'],
            'nidn' => ['nullable', 'string', 'max:20'],
            'password' => ['required', PasswordRule::min(8)],
        ], [
            'prodi_id.required_if' => 'Kaprodi harus memiliki program studi.',
            'dosen_id.required_if' => 'Akun dosen harus dihubungkan ke data dosen.',
        ]);

        if ($data['role'] === 'dosen' && ! empty($data['dosen_id'])) {
            $dosen = Dosen::find($data['dosen_id']);
            $data['prodi_id'] = $dosen?->prodi_id;
            $data['nidn'] = ($data['nidn'] ?? null) ?: $dosen?->nidn;
        }

        $user = User::create($data);
        $user->forceFill(['email_verified_at' => now()])->save();

        return back()->with('ok', 'Akun '.$user->name.' berhasil dibuat.');
    }

    public function ubahPengguna(Request $request, User $user)
    {
        abort_if($user->role === 'mahasiswa' || ($user->role === 'superadmin' && ! $request->user()->isRole('superadmin')), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'nidn' => ['nullable', 'string', 'max:20'],
            'prodi_id' => ['nullable', 'exists:prodis,id'],
            'dosen_id' => ['nullable', 'exists:dosens,id'],
            'password' => ['nullable', PasswordRule::min(8)],
        ]);

        if ($user->role === 'dosen' && ! empty($data['dosen_id'])) {
            $dosen = Dosen::find($data['dosen_id']);
            $data['prodi_id'] = $dosen?->prodi_id;
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return back()->with('ok', 'Akun '.$user->name.' berhasil diperbarui.');
    }

    public function hapusPengguna(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id || $user->role === 'mahasiswa' || ($user->role === 'superadmin' && ! $request->user()->isRole('superadmin')), 403);
        $user->delete();

        return back()->with('ok', 'Akun dihapus.');
    }

    // ---------- Daftar mahasiswa ----------
    public function mahasiswa(Request $request)
    {
        $jenis = (string) ($request->query('jenis') ?? '');
        $periode = (string) ($request->query('periode') ?? '');

        $q = User::where('role', 'mahasiswa')
            ->with(['prodi', 'pendaftaran', 'pendaftarans', 'suratPengantars'])
            ->latest();

        if ($prodi = $request->query('prodi_id')) {
            $q->where('prodi_id', $prodi);
        }
        if ($jenis !== '' || $periode !== '') {
            $q->whereHas('pendaftarans', function ($p) use ($jenis, $periode) {
                if ($jenis !== '') {
                    $p->where('jenis', $jenis);
                }
                if ($periode !== '') {
                    $p->where('periode', $periode);
                }
            });
        }
        if ($cari = $request->query('cari')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$cari%")
                ->orWhere('nim', 'like', "%$cari%")
                ->orWhere('email', 'like', "%$cari%"));
        }

        $periodeAktif = Setting::periodeAktif();
        $periodes = Pendaftaran::distinct()->orderByDesc('periode')->pluck('periode');
        if (! $periodes->contains($periodeAktif)) {
            $periodes = $periodes->prepend($periodeAktif);
        }

        return view('admin.mahasiswa', [
            'list' => $q->paginate(20)->withQueryString(),
            'prodis' => Prodi::orderBy('nama')->get(),
            'jenis' => $jenis,
            'periode' => $periode,
            'jenisList' => Pendaftaran::daftarJenis(),
            'periodes' => $periodes,
        ]);
    }

    public function verifikasiEmailMahasiswa(User $user)
    {
        abort_unless($user->role === 'mahasiswa', 403);
        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return back()->with('ok', 'Email '.$user->name.' berhasil diverifikasi.');
    }

    public function hapusMahasiswa(User $user)
    {
        abort_unless($user->role === 'mahasiswa', 403);

        foreach ($user->pendaftarans as $p) {
            foreach ((array) ($p->berkas ?? []) as $path) {
                if ($path) {
                    Storage::disk('local')->delete($path);
                }
            }
            foreach ($p->daftarScanBeritaAcara() as $scan) {
                if (! empty($scan['path'])) {
                    Storage::disk('local')->delete($scan['path']);
                }
            }
        }

        foreach ($user->suratPengantars as $sp) {
            if ($sp->file_surat) {
                Storage::disk('local')->delete($sp->file_surat);
            }
        }

        $nama = $user->name;
        $user->delete();

        return back()->with('ok', 'Akun mahasiswa '.$nama.' berhasil dihapus.');
    }

    // ---------- Pengaturan Email / SMTP ----------
    public function pengaturan()
    {
        return view('admin.pengaturan', ['mail' => Setting::mailSettings()]);
    }

    public function simpanPengaturan(Request $request)
    {
        $data = $request->validate([
            'mail_mailer' => ['required', Rule::in(['log', 'smtp'])],
            'mail_host' => ['nullable', 'required_if:mail_mailer,smtp', 'string', 'max:255'],
            'mail_port' => ['nullable', 'required_if:mail_mailer,smtp', 'integer', 'between:1,65535'],
            'mail_scheme' => ['nullable', Rule::in(['smtp', 'smtps'])],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:255'],
        ], [], [
            'mail_mailer' => 'mode pengiriman',
            'mail_host' => 'SMTP host',
            'mail_port' => 'SMTP port',
            'mail_from_address' => 'email pengirim',
            'mail_from_name' => 'nama pengirim',
        ]);

        foreach (['mail_mailer', 'mail_host', 'mail_port', 'mail_scheme', 'mail_username', 'mail_from_address', 'mail_from_name'] as $k) {
            Setting::setValue($k, isset($data[$k]) ? (string) $data[$k] : null);
        }

        if (! empty($data['mail_password'])) {
            Setting::setValue('mail_password', Crypt::encryptString($data['mail_password']));
        }

        Setting::applyMailConfig();

        return back()->with('ok', 'Pengaturan email berhasil disimpan.');
    }

    public function tesEmail(Request $request)
    {
        $data = $request->validate(['tujuan' => ['required', 'email']]);
        Setting::applyMailConfig();

        try {
            Mail::raw('Ini adalah email uji coba dari '.config('app.name').' ('.config('app.url').'). Jika Anda menerima pesan ini, konfigurasi SMTP sudah berhasil.', function ($m) use ($data) {
                $m->to($data['tujuan'])->subject('Tes Konfigurasi Email '.config('app.name'));
            });
        } catch (\Throwable $e) {
            return back()->withErrors(['tujuan' => 'Gagal mengirim email: '.$e->getMessage()]);
        }

        $mode = config('mail.default') === 'log'
            ? 'Mode masih "log" — isi email tes ditulis ke storage/logs/laravel.log.'
            : 'Email tes berhasil dikirim ke '.$data['tujuan'].'.';

        return back()->with('ok', $mode);
    }

    // ---------- Informasi & Tanggal Penting ----------
    public function informasi()
    {
        return view('admin.informasi', [
            'items' => Setting::tanggalPenting(),
            'prodis' => Prodi::orderBy('nama')->pluck('nama', 'id'),
        ]);
    }

    public function tambahInformasi(Request $request)
    {
        $data = $request->validate([
            'prodi_id' => ['nullable', 'exists:prodis,id'],
            'tanggal' => ['required', 'string', 'max:100'],
            'judul' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [], [
            'prodi_id' => 'program studi',
            'tanggal' => 'tanggal',
            'judul' => 'kegiatan / informasi',
            'keterangan' => 'keterangan',
        ]);

        $items = Setting::tanggalPenting();
        $items[] = [
            'prodi_id' => ! empty($data['prodi_id']) ? (int) $data['prodi_id'] : null,
            'tanggal' => trim($data['tanggal']),
            'judul' => trim($data['judul']),
            'keterangan' => isset($data['keterangan']) ? trim($data['keterangan']) : null,
        ];
        Setting::simpanTanggalPenting($items);

        return back()->with('ok', 'Informasi tanggal penting berhasil ditambahkan.');
    }

    public function hapusInformasi(int $index)
    {
        $items = Setting::tanggalPenting();
        abort_unless(array_key_exists($index, $items), 404);
        unset($items[$index]);
        Setting::simpanTanggalPenting($items);

        return back()->with('ok', 'Informasi dihapus.');
    }

    // ---------- Daftar ruangan ----------
    public function ruangan(Request $request)
    {
        $grup = Setting::ruangan();
        $kampusFilter = (string) ($request->query('kampus') ?? '');

        $rows = [];
        foreach ($grup as $kampus => $daftar) {
            if (! is_array($daftar) || ($kampusFilter !== '' && $kampusFilter !== $kampus)) {
                continue;
            }
            foreach ($daftar as $nama) {
                $rows[] = ['kampus' => $kampus, 'nama' => $nama];
            }
        }

        return view('admin.ruangan', [
            'rows' => $rows,
            'kampusList' => array_keys($grup),
            'kampusFilter' => $kampusFilter,
        ]);
    }

    public function tambahRuangan(Request $request)
    {
        $data = $request->validate([
            'kampus' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:100'],
        ], [], [
            'kampus' => 'kampus',
            'nama' => 'nama ruangan',
        ]);

        $kampus = trim($data['kampus']);
        $nama = trim($data['nama']);
        $grup = Setting::ruangan();

        $sudahAda = collect($grup)->flatten()->contains(fn ($r) => mb_strtolower($r) === mb_strtolower($nama));
        if ($sudahAda) {
            return back()->withInput()->withErrors(['nama' => 'Nama ruangan tersebut sudah ada di daftar.']);
        }

        $grup[$kampus][] = $nama;
        Setting::simpanRuangan($grup);

        return back()->with('ok', 'Ruangan '.$nama.' berhasil ditambahkan.');
    }

    public function ubahRuangan(Request $request)
    {
        $data = $request->validate([
            'kampus_lama' => ['required', 'string', 'max:60'],
            'nama_lama' => ['required', 'string', 'max:100'],
            'kampus' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:100'],
        ], [], [
            'kampus' => 'kampus',
            'nama' => 'nama ruangan',
        ]);

        $kampusLama = trim($data['kampus_lama']);
        $namaLama = trim($data['nama_lama']);
        $kampusBaru = trim($data['kampus']);
        $namaBaru = trim($data['nama']);

        $grup = Setting::ruangan();
        if (isset($grup[$kampusLama])) {
            $grup[$kampusLama] = array_values(array_filter(
                $grup[$kampusLama],
                fn ($r) => $r !== $namaLama
            ));
        }

        $sudahAda = collect($grup)->flatten()->contains(fn ($r) => mb_strtolower($r) === mb_strtolower($namaBaru));
        if ($sudahAda) {
            return back()->withErrors(['nama' => 'Nama ruangan tersebut sudah digunakan di daftar.']);
        }

        $grup[$kampusBaru][] = $namaBaru;
        Setting::simpanRuangan($grup);

        if ($namaLama !== $namaBaru) {
            Pendaftaran::where('ruang', $namaLama)->update(['ruang' => $namaBaru]);
        }

        return back()->with('ok', 'Ruangan berhasil diperbarui.');
    }

    public function hapusRuangan(Request $request)
    {
        $data = $request->validate([
            'kampus' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:100'],
        ]);

        $kampus = trim($data['kampus']);
        $nama = trim($data['nama']);
        $grup = Setting::ruangan();

        if (isset($grup[$kampus])) {
            $grup[$kampus] = array_values(array_filter($grup[$kampus], fn ($r) => $r !== $nama));
        }

        Setting::simpanRuangan($grup);

        return back()->with('ok', 'Ruangan '.$nama.' dihapus.');
    }

    public function hapusDosen(Dosen $dosen)
    {
        $dipakai = Pendaftaran::where('dosen_pembimbing_id', $dosen->id)
            ->orWhere('dosen_pembimbing_2_id', $dosen->id)
            ->orWhere('dosen_penguji_id', $dosen->id)
            ->orWhere('ketua_penguji_id', $dosen->id)
            ->exists();

        if ($dipakai) {
            return back()->withErrors(['dosen' => 'Dosen '.$dosen->nama.' tidak dapat dihapus karena masih tercatat sebagai pembimbing/penguji pada data pendaftaran seminar.']);
        }

        User::where('dosen_id', $dosen->id)->update(['dosen_id' => null]);
        $dosen->delete();

        return back()->with('ok', 'Data dosen '.$dosen->nama.' berhasil dihapus.');
    }

    public function lokasiPengguna(Request $request)
    {
        $role = (string) ($request->query('role') ?? '');
        $cari = trim((string) ($request->query('cari') ?? ''));

        $q = User::with('prodi')
            ->when($role !== '', fn ($w) => $w->where('role', $role))
            ->when($cari !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('name', 'like', "%{$cari}%")
                ->orWhere('email', 'like', "%{$cari}%")
                ->orWhere('nim', 'like', "%{$cari}%")
                ->orWhere('last_ip', 'like', "%{$cari}%")))
            ->orderByRaw('last_seen_at IS NULL')
            ->orderByDesc('last_seen_at')
            ->orderBy('name');

        return view('admin.lokasi', [
            'users' => $q->paginate(25)->withQueryString(),
            'role' => $role,
            'cari' => $cari,
        ]);
    }

    public function cekLokasiIp(User $user)
    {
        $ip = $user->last_ip;
        if (! $ip) {
            return back()->withErrors(['ip' => 'Pengguna ini belum memiliki catatan alamat IP.']);
        }

        $isPrivate = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        if ($isPrivate) {
            $user->update(['last_location_label' => 'IP: Jaringan Lokal / Kampus ('.$ip.')']);

            return back()->with('ok', 'IP '.$ip.' merupakan alamat jaringan lokal/internal.');
        }

        try {
            $res = Http::timeout(4)->get("http://ip-api.com/json/{$ip}?fields=status,country,regionName,city,lat,lon,isp");
            if ($res->ok() && $res->json('status') === 'success') {
                $bagian = array_filter([
                    $res->json('city'),
                    $res->json('regionName'),
                    $res->json('country'),
                ]);
                $isp = $res->json('isp');
                $label = 'IP: '.implode(', ', $bagian).($isp ? ' ('.$isp.')' : '');

                $user->update([
                    'last_location_label' => mb_substr($label, 0, 150),
                    'last_lat' => $user->last_lat ?? $res->json('lat'),
                    'last_lng' => $user->last_lng ?? $res->json('lon'),
                ]);

                return back()->with('ok', 'Lokasi IP '.$user->name.' berhasil diperbarui: '.$label);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->withErrors(['ip' => 'Gagal mengambil informasi lokasi untuk IP '.$ip.'.']);
    }

    public function aksesAkun(Request $request, User $user)
    {
        $superadmin = $request->user();
        abort_if($user->id === $superadmin->id, 422, 'Anda sudah masuk menggunakan akun ini.');

        $request->session()->put('impersonator_id', $superadmin->id);
        $request->session()->put(
            'impersonator_back',
            $user->role === 'mahasiswa' ? route('admin.mahasiswa') : route('admin.pengguna')
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->homeRoute())
            ->with('ok', 'Berhasil masuk sebagai '.$user->name.' ('.(User::ROLES[$user->role] ?? $user->role).').');
    }
}
