<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\Setting;
use App\Models\SuratPengantar;
use App\Models\User;
use App\Notifications\NotifikasiSuratPengantar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SuratPengantarController extends Controller
{
    public function mahasiswaIndex(Request $request)
    {
        $user = $request->user()->load('prodi');
        $riwayat = SuratPengantar::with('prodi')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $editId = (int) $request->query('edit');
        $edit = $editId
            ? $riwayat->first(fn ($item) => $item->id === $editId && in_array($item->status, ['menunggu', 'dikembalikan'], true))
            : $riwayat->first(fn ($item) => $item->status === 'dikembalikan');

        return view('mahasiswa.surat-pengantar', [
            'user' => $user,
            'riwayat' => $riwayat,
            's' => $edit,
            'prodis' => Prodi::orderBy('nama')->get(),
        ]);
    }

    public function mahasiswaSimpan(Request $request)
    {
        $user = $request->user();
        $konfig = SuratPengantar::konfigJenis();
        $data = $request->validate([
            'surat_id' => ['nullable', 'integer'],
            'jenis' => ['required', Rule::in(array_keys($konfig))],
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30'],
            'prodi_id' => $user->prodi_id ? ['nullable'] : ['required', 'exists:prodis,id'],
            'semester' => ['required', 'integer', 'between:1,14'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'kepada' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'alamat_instansi' => ['required', 'string', 'max:500'],
            'judul' => ['nullable', 'string', 'max:500'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ], [
            'kepada' => 'tujuan / kepada Yth.',
            'instansi' => 'nama instansi / perusahaan',
            'alamat_instansi' => 'alamat instansi',
            'judul' => 'judul/topik penelitian',
        ]);

        $cfgJenis = $konfig[$data['jenis']] ?? null;
        $data['judul'] = trim((string) ($data['judul'] ?? ''));
        if (($cfgJenis['pakai_judul'] ?? false) && $data['judul'] === '') {
            return back()->withInput()->withErrors(['judul' => 'Judul/topik wajib diisi untuk jenis surat '.$data['jenis'].'.']);
        }
        if (! ($cfgJenis['pakai_judul'] ?? false)) {
            $data['judul'] = '';
        }
        if (! ($cfgJenis['pakai_tanggal'] ?? false)) {
            $data['tanggal_mulai'] = null;
            $data['tanggal_selesai'] = null;
        }

        if ($user->prodi_id) {
            $data['prodi_id'] = $user->prodi_id;
        }

        $surat = null;
        if (! empty($data['surat_id'])) {
            $surat = SuratPengantar::where('id', $data['surat_id'])
                ->where('user_id', $user->id)
                ->whereIn('status', ['menunggu', 'dikembalikan'])
                ->first();
        }

        unset($data['surat_id']);

        if ($surat) {
            $surat->update($data + ['status' => 'menunggu', 'catatan_admin' => null]);
            $pesan = 'Perbaikan pengajuan surat pengantar berhasil dikirim ke admin.';
        } else {
            $surat = SuratPengantar::create($data + [
                'user_id' => $user->id,
                'periode' => Setting::periodeAktif(),
                'status' => 'menunggu',
            ]);
            $pesan = 'Pengajuan surat pengantar berhasil dikirim. Admin akan memproses surat untuk ditandatangani Dekan.';
        }

        try {
            $admins = User::where('role', 'admin')
                ->get()
                ->filter(fn (User $admin) => $admin->bisaAksesProdi($surat->prodi_id));
            Notification::send($admins, new NotifikasiSuratPengantar($surat->fresh(['prodi']), 'pengajuan_baru'));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('mahasiswa.surat.index')->with('ok', $pesan);
    }

    private function cekAksesProdiAdmin(Request $request, ?int $targetProdiId): void
    {
        abort_unless($request->user()->bisaAksesProdi($targetProdiId), 403, 'Anda hanya memiliki akses untuk program studi yang ditetapkan.');
    }

    public function unduh(Request $request, SuratPengantar $surat)
    {
        $user = $request->user();
        $isAdminAkses = $user->isRole('superadmin')
            || ($user->isRole('admin') && $user->bisaAksesProdi($surat->prodi_id));
        abort_unless($isAdminAkses || $surat->user_id === $user->id, 403);
        abort_unless($surat->file_surat && Storage::disk('local')->exists($surat->file_surat), 404, 'File surat pengantar belum tersedia.');

        return Storage::disk('local')->download($surat->file_surat, $surat->nama_file_surat ?: 'surat-pengantar.pdf');
    }

    public function adminIndex(Request $request)
    {
        $adminProdiIds = $request->user()->adminProdiIds();
        $status = $request->query('status', 'menunggu');
        $prodiId = count($adminProdiIds) === 1 ? (string) $adminProdiIds[0] : (string) $request->query('prodi_id', '');
        if ($prodiId !== '' && ! empty($adminProdiIds) && ! in_array((int) $prodiId, $adminProdiIds, true)) {
            $prodiId = '';
        }
        $jenis = $request->query('jenis', '');

        $q = SuratPengantar::with(['prodi', 'pemroses'])->latest('updated_at');
        if ($status !== 'semua') {
            $q->where('status', $status);
        }
        if ($prodiId !== '') {
            $q->where('prodi_id', $prodiId);
        } elseif (! empty($adminProdiIds)) {
            $q->whereIn('prodi_id', $adminProdiIds);
        }
        if ($jenis !== '') {
            $q->where('jenis', $jenis);
        }
        if ($cari = $request->query('cari')) {
            $q->where(fn ($w) => $w->where('nama', 'like', "%$cari%")
                ->orWhere('nim', 'like', "%$cari%")
                ->orWhere('instansi', 'like', "%$cari%"));
        }

        $jumlahQuery = SuratPengantar::query();
        if ($prodiId !== '') {
            $jumlahQuery->where('prodi_id', $prodiId);
        } elseif (! empty($adminProdiIds)) {
            $jumlahQuery->whereIn('prodi_id', $adminProdiIds);
        }
        if ($jenis !== '') {
            $jumlahQuery->where('jenis', $jenis);
        }

        $prodisQuery = Prodi::orderBy('nama');
        if (! empty($adminProdiIds)) {
            $prodisQuery->whereIn('id', $adminProdiIds);
        }
        $prodis = $prodisQuery->get();
        $fakultasTtd = $prodis->pluck('fakultas')->filter()->unique()->values()->map(function ($fak) {
            $key = md5((string) $fak);
            $path = Setting::getValue('dekan_ttd_'.$key);

            return [
                'nama' => $fak,
                'key' => $key,
                'ada' => $path && Storage::disk('local')->exists($path),
            ];
        });

        return view('admin.surat-index', [
            'list' => $q->paginate(10)->withQueryString(),
            'status' => $status,
            'prodiId' => $prodiId,
            'terkunciProdi' => count($adminProdiIds) === 1,
            'prodiAdminLabel' => ! empty($adminProdiIds) ? $request->user()->labelProdiAdmin() : null,
            'jenis' => $jenis,
            'prodis' => $prodis,
            'fakultasTtd' => $fakultasTtd,
            'jumlah' => $jumlahQuery->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function adminShow(Request $request, SuratPengantar $surat)
    {
        $this->cekAksesProdiAdmin($request, $surat->prodi_id);
        $surat->load(['prodi', 'pemroses']);
        $fakultas = (string) ($surat->prodi?->fakultas ?? config('sipsem.fakultas'));
        $fakultasKey = md5($fakultas);
        $ttdPath = Setting::getValue('dekan_ttd_'.$fakultasKey);

        return view('admin.surat-show', [
            's' => $surat,
            'prodis' => Prodi::orderBy('nama')->get(),
            'fakultas' => $fakultas,
            'fakultasKey' => $fakultasKey,
            'adaTtdDekan' => $ttdPath && Storage::disk('local')->exists($ttdPath),
            'dekanDefault' => $surat->nama_dekan ?: Setting::getValue('dekan_nama_'.$fakultasKey),
            'nidnDekanDefault' => $surat->nidn_dekan ?: Setting::getValue('dekan_nidn_'.$fakultasKey),
        ]);
    }

    public function adminUbahData(Request $request, SuratPengantar $surat)
    {
        $this->cekAksesProdiAdmin($request, $surat->prodi_id);
        $konfig = SuratPengantar::konfigJenis();
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys($konfig))],
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30'],
            'prodi_id' => ['required', 'exists:prodis,id'],
            'semester' => ['required', 'integer', 'between:1,14'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'kepada' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'alamat_instansi' => ['required', 'string', 'max:500'],
            'judul' => ['nullable', 'string', 'max:500'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $cfgJenis = $konfig[$data['jenis']] ?? null;
        $data['judul'] = trim((string) ($data['judul'] ?? ''));
        if (($cfgJenis['pakai_judul'] ?? false) && $data['judul'] === '') {
            return back()->withInput()->withErrors(['judul' => 'Judul/topik wajib diisi untuk jenis surat '.$data['jenis'].'.']);
        }
        if (! ($cfgJenis['pakai_judul'] ?? false)) {
            $data['judul'] = '';
        }
        if (! ($cfgJenis['pakai_tanggal'] ?? false)) {
            $data['tanggal_mulai'] = null;
            $data['tanggal_selesai'] = null;
        }

        $surat->update($data);

        return back()->with('ok', 'Data pengajuan mahasiswa berhasil diperbarui.');
    }

    public function adminTambahJenis(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:60'],
            'label' => ['required', 'string', 'max:150'],
            'pakai_judul' => ['nullable', 'boolean'],
            'pakai_tanggal' => ['nullable', 'boolean'],
        ], [], [
            'kode' => 'nama singkat jenis surat',
            'label' => 'judul lengkap jenis surat',
        ]);

        $kode = trim($data['kode']);
        $jenis = Setting::jenisSurat();
        if (isset($jenis[$kode])) {
            return back()->withErrors(['kode' => 'Jenis surat "'.$kode.'" sudah ada.']);
        }

        $jenis[$kode] = [
            'kode' => $kode,
            'label' => trim($data['label']),
            'pakai_judul' => $request->boolean('pakai_judul'),
            'pakai_tanggal' => $request->boolean('pakai_tanggal'),
        ];
        Setting::simpanJenisSurat($jenis);

        return back()->with('ok', 'Jenis surat "'.$kode.'" berhasil ditambahkan.');
    }

    public function adminUbahJenis(Request $request)
    {
        $data = $request->validate([
            'kode_lama' => ['required', 'string', 'max:60'],
            'kode' => ['required', 'string', 'max:60'],
            'label' => ['required', 'string', 'max:150'],
            'pakai_judul' => ['nullable', 'boolean'],
            'pakai_tanggal' => ['nullable', 'boolean'],
        ], [], [
            'kode' => 'nama singkat jenis surat',
            'label' => 'judul lengkap jenis surat',
        ]);

        $kodeLama = trim($data['kode_lama']);
        $kodeBaru = trim($data['kode']);
        $jenis = Setting::jenisSurat();

        if (! isset($jenis[$kodeLama])) {
            return back()->withErrors(['kode' => 'Jenis surat yang akan diubah tidak ditemukan.']);
        }
        if ($kodeBaru !== $kodeLama && isset($jenis[$kodeBaru])) {
            return back()->withErrors(['kode' => 'Jenis surat "'.$kodeBaru.'" sudah digunakan.']);
        }

        $hasil = [];
        foreach ($jenis as $k => $item) {
            if ($k === $kodeLama) {
                $hasil[$kodeBaru] = [
                    'kode' => $kodeBaru,
                    'label' => trim($data['label']),
                    'pakai_judul' => $request->boolean('pakai_judul'),
                    'pakai_tanggal' => $request->boolean('pakai_tanggal'),
                ];
            } else {
                $hasil[$k] = $item;
            }
        }
        Setting::simpanJenisSurat($hasil);

        if ($kodeBaru !== $kodeLama) {
            SuratPengantar::where('jenis', $kodeLama)->update(['jenis' => $kodeBaru]);
        }

        return back()->with('ok', 'Jenis surat berhasil diperbarui.');
    }

    public function adminHapusJenis(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:60'],
        ]);

        $kode = trim($data['kode']);
        $jenis = Setting::jenisSurat();

        if (count($jenis) <= 1) {
            return back()->withErrors(['kode' => 'Minimal harus ada 1 jenis surat yang aktif.']);
        }

        unset($jenis[$kode]);
        Setting::simpanJenisSurat($jenis);

        return back()->with('ok', 'Jenis surat "'.$kode.'" berhasil dihapus.');
    }

    public function adminSimpanDraft(Request $request, SuratPengantar $surat)
    {
        $this->cekAksesProdiAdmin($request, $surat->prodi_id);
        $data = $request->validate([
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'lampiran' => ['nullable', 'string', 'max:150'],
            'tanggal_surat' => ['nullable', 'date'],
            'nama_dekan' => ['required', 'string', 'max:255'],
            'nidn_dekan' => ['nullable', 'string', 'max:30'],
            'ttd_dekan' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'ttd_dekan.image' => 'Scan tanda tangan Dekan harus berupa gambar (PNG, JPG, atau WEBP).',
            'ttd_dekan.max' => 'Ukuran scan tanda tangan Dekan maksimal 2 MB.',
        ], [
            'nomor_surat' => 'nomor surat',
            'lampiran' => 'lampiran',
            'tanggal_surat' => 'tanggal surat',
            'nama_dekan' => 'nama Dekan',
            'nidn_dekan' => 'NUPTK / NIDN Dekan',
            'ttd_dekan' => 'scan tanda tangan Dekan',
        ]);

        unset($data['ttd_dekan']);

        $surat->update($data + [
            'status' => $surat->status === 'selesai' ? 'selesai' : 'diproses',
            'diproses_oleh' => $request->user()->id,
        ]);

        $fakultasKey = md5((string) ($surat->prodi?->fakultas ?? config('sipsem.fakultas')));
        Setting::setValue('dekan_nama_'.$fakultasKey, trim($data['nama_dekan']));
        Setting::setValue('dekan_nidn_'.$fakultasKey, isset($data['nidn_dekan']) ? trim($data['nidn_dekan']) : null);

        if ($request->hasFile('ttd_dekan')) {
            $old = Setting::getValue('dekan_ttd_'.$fakultasKey);
            if ($old) {
                Storage::disk('local')->delete($old);
            }
            $path = $request->file('ttd_dekan')->store('ttd-dekan', 'local');
            Setting::setValue('dekan_ttd_'.$fakultasKey, $path);
        }

        return back()->with('ok', 'Data surat & penandatangan Dekan tersimpan. Silakan klik Generate & Cetak Surat.');
    }

    public function lihatTtdDekan(string $fakultasKey)
    {
        $path = Setting::getValue('dekan_ttd_'.$fakultasKey);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function simpanTtdDekan(Request $request)
    {
        $data = $request->validate([
            'fakultas' => ['required', 'string', 'max:255'],
            'ttd_dekan' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'ttd_dekan.image' => 'Scan tanda tangan Dekan harus berupa gambar (PNG, JPG, atau WEBP).',
            'ttd_dekan.max' => 'Ukuran scan tanda tangan Dekan maksimal 2 MB.',
        ]);

        $fakultasKey = md5(trim($data['fakultas']));
        $old = Setting::getValue('dekan_ttd_'.$fakultasKey);
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        $path = $request->file('ttd_dekan')->store('ttd-dekan', 'local');
        Setting::setValue('dekan_ttd_'.$fakultasKey, $path);

        return back()->with('ok', 'Scan tanda tangan Dekan '.$data['fakultas'].' berhasil disimpan.');
    }

    public function hapusTtdDekan(Request $request)
    {
        $data = $request->validate([
            'fakultas' => ['required', 'string', 'max:255'],
        ]);

        $fakultasKey = md5(trim($data['fakultas']));
        $old = Setting::getValue('dekan_ttd_'.$fakultasKey);
        if ($old) {
            Storage::disk('local')->delete($old);
            Setting::setValue('dekan_ttd_'.$fakultasKey, null);
        }

        return back()->with('ok', 'Scan tanda tangan Dekan dihapus.');
    }

    public function adminCetak(Request $request, SuratPengantar $surat)
    {
        $this->cekAksesProdiAdmin($request, $surat->prodi_id);
        $surat->load('prodi');
        $fakultasKey = md5((string) ($surat->prodi?->fakultas ?? config('sipsem.fakultas')));
        if (! $surat->nama_dekan) {
            $surat->nama_dekan = Setting::getValue('dekan_nama_'.$fakultasKey);
            $surat->nidn_dekan = $surat->nidn_dekan ?: Setting::getValue('dekan_nidn_'.$fakultasKey);
        }

        return view('cetak.surat-pengantar', [
            's' => $surat,
            'p' => $surat,
        ]);
    }

    public function adminKirim(Request $request, SuratPengantar $surat)
    {
        $this->cekAksesProdiAdmin($request, $surat->prodi_id);
        $data = $request->validate([
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'lampiran' => ['nullable', 'string', 'max:150'],
            'tanggal_surat' => ['nullable', 'date'],
            'nama_dekan' => ['nullable', 'string', 'max:255'],
            'nidn_dekan' => ['nullable', 'string', 'max:30'],
            'file_surat' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'file_surat.required' => 'Unggah file scan surat yang sudah ditandatangani & dicap Dekan.',
            'file_surat.mimes' => 'File scan surat harus berupa PDF, JPG, atau PNG.',
            'file_surat.max' => 'Ukuran file surat maksimal 10 MB.',
        ]);

        if ($surat->file_surat) {
            Storage::disk('local')->delete($surat->file_surat);
        }

        $uploaded = $request->file('file_surat');
        $path = $uploaded->store('surat-pengantar/'.$surat->id, 'local');

        $surat->update([
            'nomor_surat' => $data['nomor_surat'] ?? $surat->nomor_surat,
            'lampiran' => $data['lampiran'] ?? $surat->lampiran,
            'tanggal_surat' => $data['tanggal_surat'] ?? $surat->tanggal_surat ?? now()->toDateString(),
            'nama_dekan' => $data['nama_dekan'] ?? $surat->nama_dekan,
            'nidn_dekan' => $data['nidn_dekan'] ?? $surat->nidn_dekan,
            'file_surat' => $path,
            'nama_file_surat' => $uploaded->getClientOriginalName(),
            'status' => 'selesai',
            'catatan_admin' => null,
            'diproses_oleh' => $request->user()->id,
            'selesai_pada' => now(),
        ]);

        try {
            $surat->user->notify(new NotifikasiSuratPengantar($surat->fresh(['prodi']), 'selesai'));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('admin.surat.index', ['status' => 'selesai'])
            ->with('ok', 'Surat pengantar '.$surat->nama.' berhasil diunggah dan dikirim ke akun mahasiswa.');
    }

    public function adminKembalikan(Request $request, SuratPengantar $surat)
    {
        $this->cekAksesProdiAdmin($request, $surat->prodi_id);
        $data = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:1000'],
        ], [
            'catatan_admin.required' => 'Tuliskan alasan/catatan pengembalian untuk mahasiswa.',
        ]);

        $surat->update([
            'status' => 'dikembalikan',
            'catatan_admin' => $data['catatan_admin'],
            'diproses_oleh' => $request->user()->id,
        ]);

        try {
            $surat->user->notify(new NotifikasiSuratPengantar($surat->fresh(['prodi']), 'dikembalikan'));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('admin.surat.index')
            ->with('ok', 'Pengajuan surat '.$surat->nama.' dikembalikan ke mahasiswa.');
    }
}
