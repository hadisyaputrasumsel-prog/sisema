<?php

namespace App\Http\Controllers;

use App\Models\DokumenPascaSeminar;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Notifications\NotifikasiPetugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class DokumenPascaSeminarController extends Controller
{
    public function index(Request $request, Pendaftaran $pendaftaran)
    {
        $user = $request->user();
        $akses = $this->cekAkses($user, $pendaftaran);

        $pendaftaran->load([
            'prodi',
            'pembimbing',
            'pembimbing2',
            'penguji',
            'ketuaPenguji',
            'dokumenPascaSeminars.pengunggah',
        ]);

        $dokumenPetugas = $pendaftaran->dokumenPascaSeminars
            ->where('kategori', DokumenPascaSeminar::KATEGORI_PETUGAS)
            ->values();

        $dokumenMahasiswa = $pendaftaran->dokumenPascaSeminars
            ->where('kategori', DokumenPascaSeminar::KATEGORI_MAHASISWA)
            ->values();

        $backUrl = match (true) {
            $user->isRole('mahasiswa') => route('mahasiswa.index'),
            $user->isRole('kaprodi') && $request->query('asal') === 'kaprodi' => route('kaprodi.index', ['tab' => 'terjadwal']),
            $user->isRole('dosen', 'kaprodi') => route('dosen.index'),
            $user->isRole('admin') => route('admin.show', $pendaftaran),
            default => url('/'),
        };

        return view('pasca-seminar.index', [
            'p' => $pendaftaran,
            'dokumenPetugas' => $dokumenPetugas,
            'dokumenMahasiswa' => $dokumenMahasiswa,
            'bisaUploadPetugas' => $akses['bisaUploadPetugas'],
            'bisaUploadMahasiswa' => $akses['bisaUploadMahasiswa'],
            'isKaprodiOrAdmin' => $akses['isKaprodiOrAdmin'],
            'backUrl' => $backUrl,
        ]);
    }

    public function simpan(Request $request, Pendaftaran $pendaftaran)
    {
        $user = $request->user();
        $akses = $this->cekAkses($user, $pendaftaran);

        abort_unless(
            $akses['bisaUploadPetugas'] || $akses['bisaUploadMahasiswa'],
            403,
            'Anda tidak memiliki akses untuk mengunggah dokumen pasca-seminar ini.'
        );

        $data = $request->validate([
            'judul_dokumen' => ['required', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ], [
            'judul_dokumen.required' => 'Nama / jenis dokumen wajib diisi.',
            'file.required' => 'File dokumen wajib dipilih.',
            'file.mimes' => 'File harus berupa PDF, JPG, PNG, DOC, atau DOCX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $uploaded = $request->file('file');
        $path = $uploaded->store("pasca_seminar/{$pendaftaran->id}", 'local');

        if ($akses['bisaUploadMahasiswa']) {
            $kategori = DokumenPascaSeminar::KATEGORI_MAHASISWA;
            $peran = 'mahasiswa';
        } else {
            $kategori = DokumenPascaSeminar::KATEGORI_PETUGAS;
            $peran = $akses['peranPetugas'];
        }

        $dokumen = DokumenPascaSeminar::create([
            'pendaftaran_id' => $pendaftaran->id,
            'user_id' => $user->id,
            'peran_pengunggah' => $peran,
            'kategori' => $kategori,
            'judul_dokumen' => trim($data['judul_dokumen']),
            'catatan' => isset($data['catatan']) ? trim((string) $data['catatan']) ?: null : null,
            'path' => $path,
            'nama_file' => $uploaded->getClientOriginalName(),
        ]);

        $this->kirimNotifikasi($pendaftaran, $dokumen, $user);

        return back()->with('ok', 'Dokumen "'.$dokumen->judul_dokumen.'" berhasil diunggah.');
    }

    public function unduh(Request $request, DokumenPascaSeminar $dokumen)
    {
        $pendaftaran = $dokumen->pendaftaran;
        $this->cekAkses($request->user(), $pendaftaran);

        abort_unless($dokumen->path && Storage::disk('local')->exists($dokumen->path), 404, 'File dokumen tidak ditemukan.');

        return Storage::disk('local')->response($dokumen->path, $dokumen->nama_file);
    }

    public function hapus(Request $request, DokumenPascaSeminar $dokumen)
    {
        $user = $request->user();
        $pendaftaran = $dokumen->pendaftaran;
        $akses = $this->cekAkses($user, $pendaftaran);

        abort_unless(
            $dokumen->user_id === $user->id || $akses['isKaprodiOrAdmin'],
            403,
            'Anda tidak berhak menghapus dokumen ini.'
        );

        if ($dokumen->path) {
            Storage::disk('local')->delete($dokumen->path);
        }

        $judul = $dokumen->judul_dokumen;
        $dokumen->delete();

        return back()->with('ok', 'Dokumen "'.$judul.'" berhasil dihapus.');
    }

    private function cekAkses(User $user, Pendaftaran $p): array
    {
        abort_unless($p->status === 'terjadwal', 404, 'Dokumen pasca-seminar hanya tersedia setelah seminar terjadwal.');

        $dosenId = $user->effectiveDosenId();
        $isPembimbing = $dosenId && in_array($dosenId, array_filter([
            $p->dosen_pembimbing_id,
            $p->dosen_pembimbing_2_id,
        ]), true);
        $isPenguji = $dosenId && in_array($dosenId, array_filter([
            $p->dosen_penguji_id,
            $p->dosen_penguji_2_id,
            $p->ketua_penguji_id,
        ]), true);
        $isKaprodi = $user->isRole('kaprodi') && (! $user->prodi_id || $user->prodi_id === $p->prodi_id);
        $isAdmin = $user->isRole('superadmin')
            || ($user->isRole('admin') && (! $user->prodi_id || (int) $user->prodi_id === (int) $p->prodi_id));
        $isMahasiswaOwner = $user->isRole('mahasiswa') && $p->user_id === $user->id;

        abort_unless(
            $isMahasiswaOwner || $isPembimbing || $isPenguji || $isKaprodi || $isAdmin,
            403,
            'Anda tidak memiliki akses ke dokumen pasca-seminar ini.'
        );

        $peranPetugas = match (true) {
            $isKaprodi => 'kaprodi',
            $isPembimbing => 'pembimbing',
            $isPenguji => 'penguji',
            default => 'petugas',
        };

        return [
            'bisaUploadMahasiswa' => $isMahasiswaOwner,
            'bisaUploadPetugas' => $isKaprodi || $isPembimbing || $isPenguji,
            'peranPetugas' => $peranPetugas,
            'isKaprodiOrAdmin' => $isKaprodi || $isAdmin,
        ];
    }

    private function kirimNotifikasi(Pendaftaran $p, DokumenPascaSeminar $dokumen, User $pengunggah): void
    {
        if ($dokumen->kategori === DokumenPascaSeminar::KATEGORI_PETUGAS) {
            if ($p->user) {
                $p->user->notify(new NotifikasiPetugas(
                    $p,
                    'pasca_petugas',
                    $dokumen->labelPeran().' mengunggah "'.$dokumen->judul_dokumen.'" untuk seminar '.$p->jenis.' Anda.',
                ));
            }

            return;
        }

        // Mahasiswa mengunggah kelengkapan: beri tahu Pembimbing 1/2 dan Kaprodi prodi terkait
        $dosenIds = array_values(array_filter([
            $p->dosen_pembimbing_id,
            $p->dosen_pembimbing_2_id,
        ]));

        $penerima = User::query()
            ->where('id', '!=', $pengunggah->id)
            ->where(function ($q) use ($dosenIds, $p) {
                if (! empty($dosenIds)) {
                    $q->whereIn('dosen_id', $dosenIds);
                }
                $q->orWhere(function ($k) use ($p) {
                    $k->where('role', 'kaprodi')
                        ->where(fn ($w) => $w->whereNull('prodi_id')->orWhere('prodi_id', $p->prodi_id));
                });
            })
            ->get();

        if ($penerima->isNotEmpty()) {
            Notification::send($penerima, new NotifikasiPetugas(
                $p,
                'pasca_mahasiswa',
                $p->nama.' ('.$p->nim.') mengunggah kelengkapan "'.$dokumen->judul_dokumen.'".',
            ));
        }
    }
}
