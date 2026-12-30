<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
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

        $bimbinganQuery = Pendaftaran::with(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'penguji2', 'ketuaPenguji', 'dokumenPascaSeminars'])
            ->where(fn ($q) => $q->where('dosen_pembimbing_id', $dosenId)->orWhere('dosen_pembimbing_2_id', $dosenId))
            ->latest('updated_at');

        $mengujiQuery = Pendaftaran::with(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'penguji2', 'ketuaPenguji', 'dokumenPascaSeminars'])
            ->where('status', 'terjadwal')
            ->whereNotNull('dokumen_jadwal')
            ->where(fn ($q) => $q->where('dosen_penguji_id', $dosenId)
                ->orWhere('dosen_penguji_2_id', $dosenId)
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

    public function cetakBeritaAcara(Request $request, Pendaftaran $pendaftaran)
    {
        abort_unless($pendaftaran->status === 'terjadwal', 404, 'Berita acara hanya tersedia setelah ujian terjadwal.');
        $user = $request->user();
        $dosenId = $user->effectiveDosenId();
        $isDosenTerkait = $dosenId && in_array($dosenId, array_filter([
            $pendaftaran->dosen_pembimbing_id,
            $pendaftaran->dosen_pembimbing_2_id,
            $pendaftaran->dosen_penguji_id,
            $pendaftaran->dosen_penguji_2_id,
            $pendaftaran->ketua_penguji_id,
        ]), true);
        $isAdminAkses = $user->isRole('superadmin')
            || ($user->isRole('admin') && $user->bisaAksesProdi($pendaftaran->prodi_id));
        $isKaprodiAkses = $user->isRole('kaprodi') && (! $user->prodi_id || (int) $user->prodi_id === (int) $pendaftaran->prodi_id);

        abort_unless($isAdminAkses || $isKaprodiAkses || $isDosenTerkait, 403);

        return view('cetak.berita-acara', [
            'p' => $pendaftaran->load(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'penguji2', 'ketuaPenguji']),
        ]);
    }

    public function beritaAcara(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAksesBeritaAcara($request, $pendaftaran);

        return view('dosen.berita-acara', [
            'p' => $pendaftaran->load(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'penguji2', 'ketuaPenguji']),
        ]);
    }

    public function simpanBeritaAcara(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAksesBeritaAcara($request, $pendaftaran);

        $data = $request->validate([
            'tanggal_berita_acara' => ['required', 'date'],
            'judul' => ['required', 'string', 'max:500'],
            'hasil_status' => ['required', Rule::in(Pendaftaran::HASIL_STATUS)],
            'hasil_nilai' => ['required', Rule::in(Pendaftaran::HASIL_NILAI)],
            'nilai_angka' => ['nullable', 'numeric', 'between:0,100'],
            'berita_acara_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'lampiran_file' => ['nullable', 'array'],
            'lampiran_file.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'lampiran_keterangan' => ['nullable', 'array'],
            'lampiran_keterangan.*' => ['nullable', 'string', 'max:150'],
            'hapus_lampiran' => ['nullable', 'array'],
            'hapus_lampiran.*' => ['integer', 'min:0'],
        ], [
            'berita_acara_file.mimes' => 'File scan harus berupa PDF, JPG, atau PNG.',
            'berita_acara_file.max' => 'Ukuran file scan maksimal 10 MB.',
            'lampiran_file.*.mimes' => 'Setiap file scan harus berupa PDF, JPG, atau PNG.',
            'lampiran_file.*.max' => 'Ukuran setiap file scan maksimal 10 MB.',
        ], [
            'tanggal_berita_acara' => 'tanggal ujian / berita acara',
            'judul' => 'judul laporan',
            'hasil_status' => 'pilihan dinyatakan',
            'hasil_nilai' => 'hasil nilai',
            'nilai_angka' => 'nilai angka',
        ]);

        $existing = $pendaftaran->daftarScanBeritaAcara();
        $hapus = array_map('intval', $request->input('hapus_lampiran', []));
        $files = [];
        foreach ($existing as $idx => $item) {
            if (in_array($idx, $hapus, true)) {
                if (! empty($item['path'])) {
                    Storage::disk('local')->delete($item['path']);
                }
                continue;
            }
            $files[] = $item;
        }

        if ($request->hasFile('berita_acara_file')) {
            $files[] = [
                'keterangan' => 'Scan Berita Acara',
                'path' => $request->file('berita_acara_file')->store("berita_acara/{$pendaftaran->id}", 'local'),
            ];
        }

        $keterangans = $request->input('lampiran_keterangan', []);
        foreach ($request->file('lampiran_file', []) as $idx => $uploaded) {
            if (! $uploaded) {
                continue;
            }
            $ket = trim((string) ($keterangans[$idx] ?? ''));
            $files[] = [
                'keterangan' => $ket !== '' ? $ket : 'Lampiran Berita Acara '.(count($files) + 1),
                'path' => $uploaded->store("berita_acara/{$pendaftaran->id}", 'local'),
            ];
        }

        if (empty($files)) {
            return back()->withInput()->withErrors(['lampiran_file' => 'Minimal 1 file scan berita acara wajib diunggah.']);
        }

        unset($data['berita_acara_file'], $data['lampiran_file'], $data['lampiran_keterangan'], $data['hapus_lampiran']);

        $pendaftaran->update($data + [
            'berita_acara_files' => $files,
            'berita_acara_file' => $files[0]['path'] ?? null,
            'berita_acara_oleh' => $request->user()->id,
            'berita_acara_pada' => now(),
        ]);

        AuditLog::catat('simpan_berita_acara', "Menyimpan berita acara {$pendaftaran->jenis} {$pendaftaran->nama} ({$pendaftaran->nim}): {$data['hasil_status']} (Nilai {$data['hasil_nilai']}).", $pendaftaran);

        $redirect = $request->input('asal') === 'kaprodi'
            ? route('kaprodi.index', ['tab' => 'terjadwal'])
            : route('dosen.index');

        return redirect($redirect)->with('ok', 'Berita acara hasil ujian '.$pendaftaran->nama.' berhasil disimpan.');
    }

    public function scanBeritaAcara(Request $request, Pendaftaran $pendaftaran, ?int $index = null)
    {
        $user = $request->user();
        $dosenId = $user->effectiveDosenId();
        $isDosenTerkait = $dosenId && in_array($dosenId, array_filter([
            $pendaftaran->dosen_pembimbing_id,
            $pendaftaran->dosen_pembimbing_2_id,
            $pendaftaran->dosen_penguji_id,
            $pendaftaran->dosen_penguji_2_id,
            $pendaftaran->ketua_penguji_id,
        ]), true);

        $isAdminAkses = $user->isRole('superadmin')
            || ($user->isRole('admin') && $user->bisaAksesProdi($pendaftaran->prodi_id));
        $isKaprodiAkses = $user->isRole('kaprodi') && (! $user->prodi_id || (int) $user->prodi_id === (int) $pendaftaran->prodi_id);

        abort_unless($isAdminAkses || $isKaprodiAkses || $pendaftaran->user_id === $user->id || $isDosenTerkait, 403);

        $daftar = $pendaftaran->daftarScanBeritaAcara();
        $path = $daftar[$index ?? 0]['path'] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'File scan berita acara tidak ditemukan.');

        return Storage::disk('local')->response($path);
    }

    private function cekAksesBeritaAcara(Request $request, Pendaftaran $p): void
    {
        abort_unless($p->status === 'terjadwal', 404, 'Berita acara hanya bisa diisi setelah ujian terjadwal.');
        $user = $request->user();
        $isKaprodiProdi = $user->isRole('kaprodi') && (! $user->prodi_id || $user->prodi_id === $p->prodi_id);
        $dosenId = $user->effectiveDosenId();
        $terkait = $dosenId && in_array($dosenId, array_filter([
            $p->dosen_pembimbing_id,
            $p->dosen_pembimbing_2_id,
        ]), true);
        abort_unless($isKaprodiProdi || $terkait, 403, 'Anda tidak terdaftar sebagai pembimbing atau Kaprodi prodi mahasiswa ini.');
    }
}
