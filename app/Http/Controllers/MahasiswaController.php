<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Pedoman;
use App\Models\Pendaftaran;
use App\Models\Prodi;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NotifikasiPetugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('prodi');

        $dosensQuery = Dosen::with('prodi')->aktif();
        if ($user->prodi_id) {
            $dosensQuery->where('dosens.prodi_id', $user->prodi_id);
        }
        $dosens = $dosensQuery->get();
        if ($dosens->isEmpty() && $user->prodi?->fakultas) {
            $dosens = Dosen::with('prodi')
                ->aktif()
                ->where('prodis.fakultas', $user->prodi->fakultas)
                ->get();
        }

        $riwayat = $user->pendaftarans()
            ->with(['pembimbing.prodi', 'pembimbing2.prodi', 'ketuaPenguji', 'penguji', 'penguji2', 'prodi', 'dokumenPascaSeminars'])
            ->get();

        $aktif = $riwayat->first(fn ($item) => $item->bisaDiubahMahasiswa());
        $menungguJadwal = $riwayat->first(fn ($item) => $item->status === 'terverifikasi');

        return view('mahasiswa.index', [
            'user' => $user,
            'riwayat' => $riwayat,
            'p' => $aktif ?? $menungguJadwal,
            'kunci' => ! $aktif && (bool) $menungguJadwal,
            'prodis' => Prodi::orderBy('nama')->get(),
            'dosens' => $dosens,
            'periodeAktif' => Setting::periodeAktif(),
            'tanggalPenting' => Setting::tanggalPentingUntuk($user->prodi_id),
            'pedomans' => Pedoman::where(fn ($q) => $q->whereNull('prodi_id')->when($user->prodi_id, fn ($w) => $w->orWhere('prodi_id', $user->prodi_id)))->latest()->get(),
        ]);
    }

    public function simpan(Request $request)
    {
        $user = $request->user();
        $p = $user->pendaftarans()->whereIn('status', ['menunggu', 'dikembalikan'])->latest()->first();
        $menungguJadwal = ! $p && $user->pendaftarans()->where('status', 'terverifikasi')->exists();

        abort_if($menungguJadwal, 403, 'Pendaftaran sudah diverifikasi dan sedang menunggu jadwal Kaprodi.');

        $berkasList = Pendaftaran::berkasUntuk($request->input('jenis'));
        $berkasUnggah = Pendaftaran::berkasUnggahUntuk($request->input('jenis'));
        $butuhPembimbing2 = Pendaftaran::butuhDuaPembimbing($request->input('jenis'));

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30'],
            'prodi_id' => ['required', 'exists:prodis,id'],
            'semester' => ['required', 'integer', 'between:1,14'],
            'jenis' => ['required', Rule::in(Pendaftaran::daftarJenis())],
            'no_hp' => ['required', 'string', 'max:20'],
            'dosen_pembimbing_id' => ['required', Rule::exists('dosens', 'id')->where('aktif', true)],
            'dosen_pembimbing_2_id' => [
                'nullable',
                ...($butuhPembimbing2 ? ['required'] : []),
                'different:dosen_pembimbing_id',
                Rule::exists('dosens', 'id')->where('aktif', true),
            ],
            'judul' => ['required', 'string', 'max:500'],
            'berkas' => ['nullable', 'array', 'max:'.count($berkasUnggah)],
            'berkas.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'dosen_pembimbing_2_id.required' => 'Dosen pembimbing 2 wajib dipilih untuk '.$request->input('jenis').'.',
            'dosen_pembimbing_2_id.different' => 'Dosen pembimbing 2 tidak boleh sama dengan pembimbing 1.',
            'berkas.*.mimes' => 'Berkas harus berupa file PDF, JPG, atau PNG.',
            'berkas.*.max' => 'Ukuran setiap berkas maksimal 5 MB.',
        ], [
            'prodi_id' => 'program studi', 'no_hp' => 'nomor HP', 'dosen_pembimbing_id' => 'dosen pembimbing 1', 'dosen_pembimbing_2_id' => 'dosen pembimbing 2', 'judul' => 'judul laporan',
        ]);

        if (! $butuhPembimbing2) {
            $data['dosen_pembimbing_2_id'] = null;
        }

        $periode = $p?->periode ?? Setting::periodeAktif();

        if (! $p) {
            $duplikat = $user->pendaftarans()
                ->where('jenis', $data['jenis'])
                ->where('periode', $periode)
                ->exists();

            if ($duplikat) {
                return back()->withInput()->withErrors([
                    'jenis' => "Anda sudah terdaftar untuk seminar {$data['jenis']} pada periode {$periode}. Pilih jenis seminar lain.",
                ]);
            }
        }

        $berkas = $p?->berkas ?? [];
        foreach (array_keys($berkasUnggah) as $i) {
            if ($request->hasFile("berkas.$i")) {
                if (! empty($berkas[$i])) {
                    Storage::disk('local')->delete($berkas[$i]);
                }
                $berkas[$i] = $request->file("berkas.$i")->store("berkas/{$user->id}", 'local');
            }
        }

        unset($data['berkas']);
        $data['berkas'] = $berkas;
        if ($user->prodi_id) {
            $data['prodi_id'] = $user->prodi_id;
        }
        $data['periode'] = $periode;
        $data['status'] = 'menunggu';

        if ($p) {
            $p->update($data);
            $pesan = 'Formulir berhasil dikirim ulang. Silakan tunggu verifikasi admin.';
        } else {
            $p = $user->pendaftarans()->create($data + ['ceklist' => array_fill(0, count($berkasList), false)]);
            $pesan = 'Pendaftaran seminar '.$data['jenis'].' berhasil dikirim. Silakan tunggu verifikasi admin.';
        }

        try {
            $admins = User::where('role', 'admin')
                ->where(fn ($q) => $q->where('prodi_id', $p->prodi_id)->orWhereNull('prodi_id'))
                ->get();
            Notification::send($admins, new NotifikasiPetugas($p->fresh(['prodi']), 'daftar_baru'));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('mahasiswa.index')->with('ok', $pesan);
    }

    public function berkas(Request $request, Pendaftaran $pendaftaran, int $index)
    {
        $user = $request->user();
        $isDosenTerkait = $user->isRole('dosen') && $user->dosen_id && in_array($user->dosen_id, array_filter([
            $pendaftaran->dosen_pembimbing_id,
            $pendaftaran->dosen_pembimbing_2_id,
            $pendaftaran->dosen_penguji_id,
            $pendaftaran->dosen_penguji_2_id,
            $pendaftaran->ketua_penguji_id,
        ]), true);

        $isAdminAkses = $user->isRole('superadmin')
            || ($user->isRole('admin') && (! $user->prodi_id || (int) $user->prodi_id === (int) $pendaftaran->prodi_id));
        $isKaprodiAkses = $user->isRole('kaprodi') && (! $user->prodi_id || (int) $user->prodi_id === (int) $pendaftaran->prodi_id);

        abort_unless($isAdminAkses || $isKaprodiAkses || $pendaftaran->user_id === $user->id || $isDosenTerkait, 403);
        abort_unless(array_key_exists($index, Pendaftaran::berkasUnggahUntuk($pendaftaran->jenis)), 404, 'Berkas tidak ditemukan.');

        $path = $pendaftaran->berkas[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('local')->response($path);
    }

    public function email(Request $request)
    {
        return view('mahasiswa.email', ['user' => $request->user()]);
    }

    public function simpanEmail(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['required', 'current_password'],
        ], [
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'password.current_password' => 'Kata sandi saat ini tidak sesuai.',
        ], [
            'email' => 'email baru',
            'password' => 'kata sandi saat ini',
        ]);

        $emailBaru = strtolower(trim($data['email']));
        if ($emailBaru === strtolower($user->email)) {
            return back()->with('ok', 'Email tidak berubah.');
        }

        $user->forceFill([
            'email' => $emailBaru,
            'email_verified_at' => null,
        ])->save();

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('verification.notice')->with('ok', 'Email berhasil diubah. Silakan cek kotak masuk email baru Anda untuk verifikasi.');
    }

    public function password(Request $request)
    {
        return view('mahasiswa.password', ['user' => $request->user()]);
    }

    public function simpanPassword(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ], [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with('ok', 'Kata sandi akun berhasil diperbarui.');
    }

    public function cetakJadwal(Request $request)
    {
        $user = $request->user()->load('prodi');
        $periode = $request->query('periode', '');

        $q = Pendaftaran::with(['pembimbing', 'pembimbing2', 'ketuaPenguji', 'penguji', 'penguji2'])
            ->where('status', 'terjadwal');

        if ($user->prodi_id) {
            $q->where('prodi_id', $user->prodi_id);
        }
        if ($periode !== '') {
            $q->where('periode', $periode);
        }

        $pSaya = $user->pendaftarans()
            ->where('status', 'terjadwal')
            ->whereNotNull('dokumen_jadwal')
            ->latest()
            ->first();

        abort_unless($pSaya, 403, 'Jadwal seminar Anda belum difinalkan permanen oleh Kaprodi.');

        $q->where('dokumen_jadwal', $pSaya->dokumen_jadwal);

        $kaprodi = User::where('role', 'kaprodi')
            ->when($user->prodi_id, fn ($w) => $w->where('prodi_id', $user->prodi_id))
            ->first();

        return view('cetak.jadwal', [
            'list' => $q->orderBy('tanggal_ujian')->orderBy('ruang')->orderBy('jam_ujian')->get(),
            'prodi' => $user->prodi,
            'periode' => $periode ?: Setting::periodeAktif(),
            'kaprodi' => $kaprodi,
            'tanggalTtd' => Setting::tanggalCetakUntuk($user->prodi_id),
        ]);
    }
}
