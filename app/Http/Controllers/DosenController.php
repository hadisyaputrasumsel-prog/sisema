<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Pendaftaran;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DosenController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('dosen.prodi');
        $dosenId = $user->effectiveDosenId();
        $dosen = $user->dosen ?? ($dosenId ? Dosen::with('prodi')->find($dosenId) : null);
        $tab = $request->query('tab', 'bimbingan');
        $periode = $request->query('periode', '');

        $bimbinganQuery = Pendaftaran::with(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'ketuaPenguji'])
            ->where(fn ($q) => $q->where('dosen_pembimbing_id', $dosenId)->orWhere('dosen_pembimbing_2_id', $dosenId))
            ->latest('updated_at');

        $mengujiQuery = Pendaftaran::with(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'ketuaPenguji'])
            ->where('status', 'terjadwal')
            ->where(fn ($q) => $q->where('dosen_penguji_id', $dosenId)
                ->orWhere('ketua_penguji_id', $dosenId)
                ->orWhere('dosen_pembimbing_id', $dosenId))
            ->orderBy('tanggal_ujian')
            ->orderBy('jam_ujian');

        if ($periode !== '') {
            $bimbinganQuery->where('periode', $periode);
            $mengujiQuery->where('periode', $periode);
        }

        $bimbingan = $dosenId ? $bimbinganQuery->get() : collect();
        $menguji = $dosenId ? $mengujiQuery->get() : collect();

        $periodeAktif = Setting::periodeAktif();
        $periodes = Pendaftaran::distinct()->orderByDesc('periode')->pluck('periode');
        if (! $periodes->contains($periodeAktif)) {
            $periodes = $periodes->prepend($periodeAktif);
        }

        return view('dosen.index', [
            'user' => $user,
            'dosen' => $dosen,
            'dosenId' => $dosenId,
            'tab' => $tab,
            'periode' => $periode,
            'periodes' => $periodes,
            'bimbingan' => $bimbingan,
            'menguji' => $menguji,
            'list' => $tab === 'menguji' ? $menguji : $bimbingan,
            'tanggalPenting' => $user->prodi_id
                ? Setting::tanggalPentingUntuk($user->prodi_id)
                : Setting::tanggalPenting(),
        ]);
    }

    public function beritaAcara(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAksesBeritaAcara($request, $pendaftaran);

        return view('dosen.berita-acara', [
            'p' => $pendaftaran->load(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'ketuaPenguji']),
        ]);
    }

    public function simpanBeritaAcara(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAksesBeritaAcara($request, $pendaftaran);

        $wajibFile = empty($pendaftaran->berita_acara_file) ? 'required' : 'nullable';
        $data = $request->validate([
            'tanggal_berita_acara' => ['required', 'date'],
            'judul' => ['required', 'string', 'max:500'],
            'hasil_status' => ['required', Rule::in(Pendaftaran::HASIL_STATUS)],
            'hasil_nilai' => ['required', Rule::in(Pendaftaran::HASIL_NILAI)],
            'nilai_angka' => ['nullable', 'numeric', 'between:0,100'],
            'berita_acara_file' => [$wajibFile, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'berita_acara_file.required' => 'File scan berita acara wajib diunggah.',
            'berita_acara_file.mimes' => 'File scan harus berupa PDF, JPG, atau PNG.',
            'berita_acara_file.max' => 'Ukuran file scan maksimal 10 MB.',
        ], [
            'tanggal_berita_acara' => 'tanggal ujian / berita acara',
            'judul' => 'judul laporan',
            'hasil_status' => 'pilihan dinyatakan',
            'hasil_nilai' => 'hasil nilai',
            'nilai_angka' => 'nilai angka',
        ]);

        if ($request->hasFile('berita_acara_file')) {
            if ($pendaftaran->berita_acara_file) {
                Storage::disk('local')->delete($pendaftaran->berita_acara_file);
            }
            $data['berita_acara_file'] = $request->file('berita_acara_file')->store("berita_acara/{$pendaftaran->id}", 'local');
        } else {
            unset($data['berita_acara_file']);
        }

        $pendaftaran->update($data + [
            'berita_acara_oleh' => $request->user()->id,
            'berita_acara_pada' => now(),
        ]);

        return redirect()->route('dosen.index')->with('ok', 'Berita acara hasil ujian '.$pendaftaran->nama.' berhasil disimpan.');
    }

    public function scanBeritaAcara(Request $request, Pendaftaran $pendaftaran)
    {
        $user = $request->user();
        $dosenId = $user->effectiveDosenId();
        $isDosenTerkait = $dosenId && in_array($dosenId, array_filter([
            $pendaftaran->dosen_pembimbing_id,
            $pendaftaran->dosen_pembimbing_2_id,
            $pendaftaran->dosen_penguji_id,
            $pendaftaran->ketua_penguji_id,
        ]), true);

        abort_unless($user->isRole('admin', 'kaprodi') || $pendaftaran->user_id === $user->id || $isDosenTerkait, 403);
        abort_unless($pendaftaran->berita_acara_file && Storage::disk('local')->exists($pendaftaran->berita_acara_file), 404, 'File scan berita acara tidak ditemukan.');

        return Storage::disk('local')->response($pendaftaran->berita_acara_file);
    }

    private function cekAksesBeritaAcara(Request $request, Pendaftaran $p): void
    {
        abort_unless($p->status === 'terjadwal', 404, 'Berita acara hanya bisa diisi setelah ujian terjadwal.');
        $dosenId = $request->user()->effectiveDosenId();
        $terkait = $dosenId && in_array($dosenId, array_filter([
            $p->dosen_pembimbing_id,
            $p->dosen_pembimbing_2_id,
            $p->dosen_penguji_id,
            $p->ketua_penguji_id,
        ]), true);
        abort_unless($terkait, 403, 'Anda tidak terdaftar sebagai pembimbing/penguji mahasiswa ini.');
    }
}
