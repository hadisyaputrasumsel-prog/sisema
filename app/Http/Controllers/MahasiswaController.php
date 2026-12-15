<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Pendaftaran;
use App\Models\Prodi;
use App\Models\Setting;
use Illuminate\Http\Request;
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

        return view('mahasiswa.index', [
            'user' => $user,
            'p' => $user->pendaftaran()->with(['pembimbing.prodi', 'penguji', 'prodi'])->first(),
            'prodis' => Prodi::orderBy('nama')->get(),
            'dosens' => $dosens,
            'periodeAktif' => Setting::periodeAktif(),
        ]);
    }

    public function simpan(Request $request)
    {
        $user = $request->user();
        $p = $user->pendaftaran()->first();

        abort_if($p && ! $p->bisaDiubahMahasiswa(), 403, 'Pendaftaran sudah diverifikasi dan tidak bisa diubah.');

        $maxBerkas = count(Pendaftaran::BERKAS) - 1;
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30'],
            'prodi_id' => ['required', 'exists:prodis,id'],
            'semester' => ['required', 'integer', 'between:1,14'],
            'jenis' => ['required', Rule::in(Pendaftaran::JENIS)],
            'no_hp' => ['required', 'string', 'max:20'],
            'dosen_pembimbing_id' => ['required', Rule::exists('dosens', 'id')->where('aktif', true)],
            'judul' => ['required', 'string', 'max:500'],
            'berkas' => ['nullable', 'array', 'max:'.count(Pendaftaran::BERKAS_UNGGAH)],
            'berkas.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'berkas.*.mimes' => 'Berkas harus berupa file PDF, JPG, atau PNG.',
            'berkas.*.max' => 'Ukuran setiap berkas maksimal 5 MB.',
        ], [
            'prodi_id' => 'program studi', 'no_hp' => 'nomor HP', 'dosen_pembimbing_id' => 'dosen pembimbing', 'judul' => 'judul laporan',
        ]);

        $berkas = $p?->berkas ?? [];
        foreach (array_keys(Pendaftaran::BERKAS_UNGGAH) as $i) {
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
        $data['periode'] = $p?->periode ?? Setting::periodeAktif();
        $data['status'] = 'menunggu';

        if ($p) {
            $p->update($data);
            $pesan = 'Formulir berhasil dikirim ulang. Silakan tunggu verifikasi admin.';
        } else {
            $user->pendaftaran()->create($data + ['ceklist' => array_fill(0, $maxBerkas + 1, false)]);
            $pesan = 'Pendaftaran berhasil dikirim. Silakan tunggu verifikasi admin.';
        }

        return redirect()->route('mahasiswa.index')->with('ok', $pesan);
    }

    public function berkas(Request $request, Pendaftaran $pendaftaran, int $index)
    {
        $user = $request->user();
        abort_unless($user->isRole('admin', 'kaprodi') || $pendaftaran->user_id === $user->id, 403);
        abort_unless(array_key_exists($index, Pendaftaran::BERKAS_UNGGAH), 404, 'Berkas tidak ditemukan.');

        $path = $pendaftaran->berkas[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('local')->response($path);
    }
}
