<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Dosen;
use App\Models\Pendaftaran;
use App\Models\Prodi;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NotifikasiPetugas;
use App\Notifications\StatusPendaftaran;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AdminController extends Controller
{
    /** Daftar ID prodi milik admin verifikator; array kosong berarti akses semua prodi. */
    private function adminProdiIds(Request $request): array
    {
        return $request->user()->adminProdiIds();
    }

    private function cekAksesProdi(Request $request, ?int $targetProdiId): void
    {
        abort_unless($request->user()->bisaAksesProdi($targetProdiId), 403, 'Anda hanya memiliki akses untuk program studi yang ditetapkan.');
    }

    public function index(Request $request)
    {
        $adminProdiIds = $this->adminProdiIds($request);
        $status = $request->query('status', 'menunggu');
        $periode = $request->query('periode', '');
        $prodiId = count($adminProdiIds) === 1 ? (string) $adminProdiIds[0] : (string) $request->query('prodi_id', '');
        if ($prodiId !== '' && ! empty($adminProdiIds) && ! in_array((int) $prodiId, $adminProdiIds, true)) {
            $prodiId = '';
        }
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
        } elseif (! empty($adminProdiIds)) {
            $q->whereIn('prodi_id', $adminProdiIds);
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
        } elseif (! empty($adminProdiIds)) {
            $jumlahQuery->whereIn('prodi_id', $adminProdiIds);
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

        $prodisQuery = Prodi::orderBy('nama');
        if (! empty($adminProdiIds)) {
            $prodisQuery->whereIn('id', $adminProdiIds);
        }

        return view('admin.index', [
            'list' => $q->paginate(10)->withQueryString(),
            'status' => $status,
            'periode' => $periode,
            'prodiId' => $prodiId,
            'terkunciProdi' => count($adminProdiIds) === 1,
            'prodiAdminLabel' => ! empty($adminProdiIds) ? $request->user()->labelProdiAdmin() : null,
            'jenis' => $jenis,
            'jenisList' => Pendaftaran::daftarJenis(),
            'prodis' => $prodisQuery->get(),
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

    public function show(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAksesProdi($request, $pendaftaran->prodi_id);

        return view('admin.show', ['p' => $pendaftaran->load(['prodi', 'pembimbing.prodi', 'pembimbing2.prodi', 'penguji', 'penguji2', 'verifikator'])]);
    }

    public function verifikasi(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAksesProdi($request, $pendaftaran->prodi_id);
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
        AuditLog::catat('verifikasi_berkas', "Memverifikasi berkas {$pendaftaran->jenis} milik {$pendaftaran->nama} ({$pendaftaran->nim}).", $pendaftaran);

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
        $this->cekAksesProdi($request, $pendaftaran->prodi_id);
        abort_unless(in_array($pendaftaran->status, ['menunggu', 'dikembalikan']), 422);

        $request->validate(['catatan' => ['required', 'string', 'max:1000']], ['catatan.required' => 'Tulis catatan berkas apa yang kurang.']);

        $ceklist = [];
        foreach (array_keys(Pendaftaran::berkasUntuk($pendaftaran->jenis)) as $i) {
            $ceklist[$i] = (bool) $request->input("ceklist.$i");
        }

        $pendaftaran->update(['ceklist' => $ceklist, 'status' => 'dikembalikan', 'catatan' => $request->catatan]);
        $pendaftaran->user->notify(new StatusPendaftaran($pendaftaran));
        AuditLog::catat('kembalikan_berkas', "Mengembalikan berkas {$pendaftaran->jenis} milik {$pendaftaran->nama} ({$pendaftaran->nim}): {$request->catatan}", $pendaftaran);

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
        } else {
            $this->cekAksesProdi($request, $pendaftaran->prodi_id);
        }

        return view('cetak.checklist', ['p' => $pendaftaran->load(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'penguji2', 'verifikator'])]);
    }

    // ---------- Kelola akun admin, kaprodi & dosen ----------
    public function pengguna(Request $request)
    {
        $adminProdiIds = $this->adminProdiIds($request);
        $prodiId = count($adminProdiIds) === 1 ? (string) $adminProdiIds[0] : (string) $request->query('prodi_id', '');
        if ($prodiId !== '' && ! empty($adminProdiIds) && ! in_array((int) $prodiId, $adminProdiIds, true)) {
            $prodiId = '';
        }
        $role = $request->query('role', '');

        $roles = $request->user()->isRole('superadmin')
            ? ['superadmin', 'admin', 'kaprodi', 'dosen']
            : ['admin', 'kaprodi', 'dosen'];
        $q = User::whereIn('role', $roles)
            ->with(['prodi', 'dosen.prodi'])
            ->when($prodiId !== '', function ($w) use ($prodiId) {
                $w->where(function ($sub) use ($prodiId) {
                    $sub->where('prodi_id', $prodiId)
                        ->orWhereJsonContains('prodi_ids', (int) $prodiId);
                });
            })
            ->when($prodiId === '' && ! empty($adminProdiIds), function ($w) use ($adminProdiIds) {
                $w->where(function ($sub) use ($adminProdiIds) {
                    $sub->whereIn('prodi_id', $adminProdiIds);
                    foreach ($adminProdiIds as $pid) {
                        $sub->orWhereJsonContains('prodi_ids', (int) $pid);
                    }
                });
            })
            ->when($role !== '', fn ($w) => $w->where('role', $role))
            ->orderBy('role')
            ->orderBy('name');

        $semuaDosen = Dosen::with(['prodi', 'user'])
            ->leftJoin('prodis', 'prodis.id', '=', 'dosens.prodi_id')
            ->select('dosens.*')
            ->when($prodiId !== '', fn ($w) => $w->where('dosens.prodi_id', $prodiId))
            ->when($prodiId === '' && ! empty($adminProdiIds), fn ($w) => $w->whereIn('dosens.prodi_id', $adminProdiIds))
            ->orderByDesc('dosens.aktif')
            ->orderBy('prodis.nama')
            ->orderBy('dosens.nama')
            ->get();

        $kaprodiUsers = User::where('role', 'kaprodi')->get();
        $prodisQuery = Prodi::orderBy('nama');
        if (! empty($adminProdiIds)) {
            $prodisQuery->whereIn('id', $adminProdiIds);
        }

        return view('admin.pengguna', [
            'users' => $q->get(),
            'prodiId' => $prodiId,
            'terkunciProdi' => count($adminProdiIds) === 1,
            'role' => $role,
            'prodis' => $prodisQuery->get(),
            'semuaProdis' => Prodi::orderBy('nama')->get(),
            'dosens' => Dosen::with('prodi')->aktif()->when(! empty($adminProdiIds), fn ($w) => $w->whereIn('dosens.prodi_id', $adminProdiIds))->get(),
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
            'prodi_ids' => ['nullable', 'array'],
            'prodi_ids.*' => ['integer', 'exists:prodis,id'],
            'dosen_id' => ['nullable', 'required_if:role,dosen', 'exists:dosens,id'],
            'nidn' => ['nullable', 'string', 'max:20'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', PasswordRule::min(8)],
        ], [
            'prodi_id.required_if' => 'Kaprodi harus memiliki program studi.',
            'dosen_id.required_if' => 'Akun dosen harus dihubungkan ke data dosen.',
        ]);

        if ($data['role'] === 'admin') {
            $ids = array_values(array_unique(array_map('intval', $data['prodi_ids'] ?? [])));
            $data['prodi_ids'] = $ids ?: null;
            $data['prodi_id'] = count($ids) === 1 ? $ids[0] : null;
        } else {
            $data['prodi_ids'] = null;
        }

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
            'no_hp' => ['nullable', 'string', 'max:20'],
            'prodi_id' => ['nullable', 'exists:prodis,id'],
            'prodi_ids' => ['nullable', 'array'],
            'prodi_ids.*' => ['integer', 'exists:prodis,id'],
            'dosen_id' => ['nullable', 'exists:dosens,id'],
            'password' => ['nullable', PasswordRule::min(8)],
        ]);

        if ($user->role === 'admin') {
            $ids = array_values(array_unique(array_map('intval', $data['prodi_ids'] ?? [])));
            $data['prodi_ids'] = $ids ?: null;
            $data['prodi_id'] = count($ids) === 1 ? $ids[0] : null;
        } else {
            $data['prodi_ids'] = null;
        }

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
        $adminProdiIds = $this->adminProdiIds($request);
        $jenis = (string) ($request->query('jenis') ?? '');
        $periode = (string) ($request->query('periode') ?? '');
        $prodi = count($adminProdiIds) === 1 ? (string) $adminProdiIds[0] : (string) $request->query('prodi_id', '');
        if ($prodi !== '' && ! empty($adminProdiIds) && ! in_array((int) $prodi, $adminProdiIds, true)) {
            $prodi = '';
        }

        $q = User::where('role', 'mahasiswa')
            ->with(['prodi', 'pendaftaran', 'pendaftarans', 'suratPengantars'])
            ->latest();

        if ($prodi !== '') {
            $q->where('prodi_id', $prodi);
        } elseif (! empty($adminProdiIds)) {
            $q->whereIn('prodi_id', $adminProdiIds);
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

        $prodisQuery = Prodi::orderBy('nama');
        if (! empty($adminProdiIds)) {
            $prodisQuery->whereIn('id', $adminProdiIds);
        }

        return view('admin.mahasiswa', [
            'list' => $q->paginate(10)->withQueryString(),
            'prodis' => $prodisQuery->get(),
            'terkunciProdi' => count($adminProdiIds) === 1,
            'prodiAdminLabel' => ! empty($adminProdiIds) ? $request->user()->labelProdiAdmin() : null,
            'jenis' => $jenis,
            'periode' => $periode,
            'jenisList' => Pendaftaran::daftarJenis(),
            'periodes' => $periodes,
        ]);
    }

    public function verifikasiEmailMahasiswa(Request $request, User $user)
    {
        abort_unless($user->role === 'mahasiswa', 403);
        $this->cekAksesProdi($request, $user->prodi_id);
        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return back()->with('ok', 'Email '.$user->name.' berhasil diverifikasi.');
    }

    public function hapusMahasiswa(Request $request, User $user)
    {
        abort_unless($user->role === 'mahasiswa', 403);
        $this->cekAksesProdi($request, $user->prodi_id);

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

    // ---------- Pengaturan Email / SMTP & WhatsApp ----------
    public function pengaturan()
    {
        return view('admin.pengaturan', [
            'mail' => Setting::mailSettings(),
            'wa' => Setting::waSettings(),
        ]);
    }

    public function simpanWa(Request $request)
    {
        $data = $request->validate([
            'wa_mode' => ['required', Rule::in(['off', 'log', 'waha', 'http'])],
            'wa_url' => ['nullable', 'required_if:wa_mode,waha,http', 'url', 'max:255'],
            'wa_session' => ['nullable', 'string', 'max:60'],
            'wa_token' => ['nullable', 'string', 'max:255'],
        ], [], [
            'wa_mode' => 'mode WhatsApp gateway',
            'wa_url' => 'URL API WhatsApp gateway',
            'wa_session' => 'nama session',
            'wa_token' => 'API Key / Token',
        ]);

        Setting::setValue('wa_mode', $data['wa_mode']);
        Setting::setValue('wa_url', trim((string) ($data['wa_url'] ?? '')));
        Setting::setValue('wa_session', trim((string) ($data['wa_session'] ?? 'default')) ?: 'default');

        if (! empty($data['wa_token'])) {
            Setting::setValue('wa_token', Crypt::encryptString($data['wa_token']));
        }

        return back()->with('ok', 'Pengaturan WhatsApp Gateway berhasil disimpan.');
    }

    public function tesWa(Request $request)
    {
        $data = $request->validate(['tujuan_wa' => ['required', 'string', 'max:30']], [], ['tujuan_wa' => 'nomor WhatsApp tujuan']);
        $nomor = WhatsAppService::normalisasiNomor($data['tujuan_wa']);
        if (! $nomor) {
            return back()->withErrors(['tujuan_wa' => 'Format nomor WhatsApp tidak valid. Gunakan format 08... atau 628...']);
        }

        $cfg = Setting::waSettings();
        if (($cfg['wa_mode'] ?? 'off') === 'off') {
            return back()->withErrors(['tujuan_wa' => 'Mode WhatsApp Gateway masih Nonaktif. Pilih Log lokal, WAHA, atau Baileys lalu simpan terlebih dahulu.']);
        }

        try {
            WhatsAppService::kirim(
                $nomor,
                'Halo! Ini adalah pesan uji coba dari *'.config('app.name').'* ('.config('app.url').'). Jika Anda menerima pesan ini, integrasi WhatsApp Gateway sudah berhasil.',
                true
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['tujuan_wa' => 'Gagal mengirim pesan WA: '.$e->getMessage()]);
        }

        $info = $cfg['wa_mode'] === 'log'
            ? 'Mode masih "Log lokal" — isi pesan WA tes ditulis ke storage/logs/laravel.log.'
            : 'Pesan WhatsApp tes berhasil dikirim ke '.$nomor.'.';

        return back()->with('ok', $info);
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
            ->orWhere('dosen_penguji_2_id', $dosen->id)
            ->orWhere('ketua_penguji_id', $dosen->id)
            ->exists();

        if ($dipakai) {
            return back()->withErrors(['dosen' => 'Dosen '.$dosen->nama.' tidak dapat dihapus karena masih tercatat sebagai pembimbing/penguji pada data pendaftaran seminar.']);
        }

        User::where('dosen_id', $dosen->id)->update(['dosen_id' => null]);
        $dosen->delete();

        return back()->with('ok', 'Data dosen '.$dosen->nama.' berhasil dihapus.');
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

    public function exportSeminar(Request $request)
    {
        $adminProdiIds = $this->adminProdiIds($request);
        $status = $request->query('status', 'semua');
        $periode = $request->query('periode', '');
        $prodiId = count($adminProdiIds) === 1 ? (string) $adminProdiIds[0] : (string) $request->query('prodi_id', '');
        if ($prodiId !== '' && ! empty($adminProdiIds) && ! in_array((int) $prodiId, $adminProdiIds, true)) {
            $prodiId = '';
        }
        $jenis = (string) ($request->query('jenis') ?? '');
        $cari = trim((string) ($request->query('cari') ?? ''));

        $q = Pendaftaran::with(['prodi', 'pembimbing', 'pembimbing2', 'ketuaPenguji', 'penguji', 'penguji2'])
            ->latest('updated_at');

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
        } elseif (! empty($adminProdiIds)) {
            $q->whereIn('prodi_id', $adminProdiIds);
        }
        if ($jenis !== '') {
            $q->where('jenis', $jenis);
        }
        if ($cari !== '') {
            $q->where(fn ($w) => $w->where('nama', 'like', "%$cari%")->orWhere('nim', 'like', "%$cari%"));
        }

        $rows = $q->get();
        $filename = 'rekap-seminar-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No', 'NIM', 'Nama Mahasiswa', 'Program Studi', 'Semester', 'No. HP', 'Jenis Seminar', 'Periode',
                'Judul', 'Pembimbing 1', 'Pembimbing 2', 'Status', 'Tanggal Ujian', 'Waktu', 'Ruang',
                'Ketua Penguji', 'Dosen Penguji 1', 'Dosen Penguji 2', 'Hasil Ujian', 'Nilai Huruf', 'Nilai Angka',
            ]);
            foreach ($rows as $i => $p) {
                fputcsv($out, [
                    $i + 1,
                    $p->nim,
                    $p->nama,
                    $p->prodi?->nama,
                    $p->semester,
                    $p->no_hp,
                    $p->jenis,
                    $p->periode,
                    $p->judul,
                    $p->pembimbing?->nama,
                    $p->pembimbing2?->nama,
                    $p->statusLabel(),
                    $p->tanggal_ujian?->format('Y-m-d'),
                    $p->waktuUjian(),
                    $p->ruang,
                    $p->namaKetuaPenguji(),
                    $p->penguji?->nama,
                    $p->penguji2?->nama,
                    $p->hasil_status,
                    $p->hasil_nilai,
                    $p->nilai_angka,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function auditLog(Request $request)
    {
        $adminProdiIds = $this->adminProdiIds($request);
        $aksi = trim((string) $request->query('aksi', ''));
        $cari = trim((string) $request->query('cari', ''));

        $q = AuditLog::with('prodi')->latest('id');
        if (! empty($adminProdiIds)) {
            $q->whereIn('prodi_id', $adminProdiIds);
        }
        if ($aksi !== '') {
            $q->where('aksi', $aksi);
        }
        if ($cari !== '') {
            $q->where(fn ($w) => $w->where('keterangan', 'like', "%$cari%")
                ->orWhere('user_name', 'like', "%$cari%"));
        }

        return view('admin.audit-log', [
            'list' => $q->paginate(15)->withQueryString(),
            'aksi' => $aksi,
            'cari' => $cari,
            'daftarAksi' => AuditLog::distinct()->orderBy('aksi')->pluck('aksi'),
            'prodiAdminLabel' => ! empty($adminProdiIds) ? $request->user()->labelProdiAdmin() : null,
        ]);
    }
}
