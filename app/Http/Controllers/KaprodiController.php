<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Dosen;
use App\Models\Pedoman;
use App\Models\Pendaftaran;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NotifikasiPetugas;
use App\Notifications\StatusPendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class KaprodiController extends Controller
{
    /** Kaprodi hanya melihat prodinya sendiri; kaprodi tanpa prodi melihat semua. */
    private function query(Request $request)
    {
        $q = Pendaftaran::with(['prodi', 'pembimbing', 'pembimbing2', 'ketuaPenguji', 'penguji', 'penguji2', 'beritaAcaraOleh', 'dokumenPascaSeminars']);
        if ($prodi = $request->user()->prodi_id) {
            $q->where('pendaftarans.prodi_id', $prodi);
        }

        return $q;
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'perlu');
        $periode = $request->query('periode', '');
        $ba = $request->query('ba', '');
        $jenis = $request->query('jenis', '');
        $group = $request->query('group', 'jenis');
        $sort = $request->query('sort', '');
        $cari = trim((string) $request->query('cari', ''));

        $base = $this->query($request);
        if ($periode !== '') {
            $base->where('periode', $periode);
        }

        $jadwalBase = (clone $base)->where('status', 'terjadwal');
        if ($tab === 'terjadwal') {
            $qList = clone $jadwalBase;
            if ($ba === 'sudah') {
                $qList->whereNotNull('hasil_status');
            } elseif ($ba === 'belum') {
                $qList->whereNull('hasil_status');
            }
        } else {
            $qList = (clone $base)->where('status', 'terverifikasi');
        }

        $jenisCounts = (clone $qList)
            ->selectRaw('pendaftarans.jenis, count(*) as n')
            ->groupBy('pendaftarans.jenis')
            ->pluck('n', 'pendaftarans.jenis');

        if ($jenis !== '' && in_array($jenis, Pendaftaran::daftarJenis(), true)) {
            $qList->where('pendaftarans.jenis', $jenis);
        }
        if ($cari !== '') {
            $qList->where(fn ($w) => $w->where('pendaftarans.nama', 'like', "%$cari%")
                ->orWhere('pendaftarans.nim', 'like', "%$cari%")
                ->orWhere('pendaftarans.judul', 'like', "%$cari%"));
        }

        match ($sort) {
            'tanggal_asc' => $qList->orderByRaw('pendaftarans.tanggal_ujian IS NULL')->orderBy('pendaftarans.tanggal_ujian')->orderBy('pendaftarans.jam_ujian'),
            'tanggal_desc' => $qList->orderByRaw('pendaftarans.tanggal_ujian IS NULL')->orderByDesc('pendaftarans.tanggal_ujian')->orderByDesc('pendaftarans.jam_ujian'),
            'ruang' => $qList->orderByRaw('pendaftarans.ruang IS NULL')->orderBy('pendaftarans.ruang')->orderBy('pendaftarans.tanggal_ujian')->orderBy('pendaftarans.jam_ujian'),
            'ruang_desc' => $qList->orderByRaw('pendaftarans.ruang IS NULL')->orderByDesc('pendaftarans.ruang')->orderBy('pendaftarans.tanggal_ujian')->orderBy('pendaftarans.jam_ujian'),
            'nama_asc' => $qList->orderBy('pendaftarans.nama'),
            'nama_desc' => $qList->orderByDesc('pendaftarans.nama'),
            'jenis_asc' => $qList->orderBy('pendaftarans.jenis')->orderBy('pendaftarans.nama'),
            'jenis_desc' => $qList->orderByDesc('pendaftarans.jenis')->orderBy('pendaftarans.nama'),
            'nim_asc' => $qList->orderBy('pendaftarans.nim'),
            'pembimbing' => $qList->leftJoin('dosens as pb', 'pb.id', '=', 'pendaftarans.dosen_pembimbing_id')
                ->select('pendaftarans.*')
                ->orderBy('pb.nama')
                ->orderBy('pendaftarans.nama'),
            'pembimbing_desc' => $qList->leftJoin('dosens as pb', 'pb.id', '=', 'pendaftarans.dosen_pembimbing_id')
                ->select('pendaftarans.*')
                ->orderByDesc('pb.nama')
                ->orderBy('pendaftarans.nama'),
            'penguji' => $qList->leftJoin('dosens as pg', 'pg.id', '=', 'pendaftarans.dosen_penguji_id')
                ->select('pendaftarans.*')
                ->orderByRaw('pg.nama IS NULL')
                ->orderBy('pg.nama')
                ->orderBy('pendaftarans.tanggal_ujian')
                ->orderBy('pendaftarans.jam_ujian'),
            'penguji_desc' => $qList->leftJoin('dosens as pg', 'pg.id', '=', 'pendaftarans.dosen_penguji_id')
                ->select('pendaftarans.*')
                ->orderByRaw('pg.nama IS NULL')
                ->orderByDesc('pg.nama')
                ->orderBy('pendaftarans.tanggal_ujian')
                ->orderBy('pendaftarans.jam_ujian'),
            'ba_asc' => $qList->orderByRaw('pendaftarans.hasil_status IS NULL')->orderBy('pendaftarans.hasil_status')->orderBy('pendaftarans.tanggal_ujian'),
            'ba_desc' => $qList->orderByRaw('pendaftarans.hasil_status IS NOT NULL')->orderByDesc('pendaftarans.hasil_status')->orderBy('pendaftarans.tanggal_ujian'),
            'terverifikasi_desc' => $qList->orderByDesc('pendaftarans.diverifikasi_pada'),
            default => $tab === 'terjadwal'
                ? $qList->orderBy('pendaftarans.tanggal_ujian')->orderBy('pendaftarans.jam_ujian')
                : $qList->oldest('pendaftarans.diverifikasi_pada'),
        };

        $list = $qList->get();

        $periodeAktif = Setting::periodeAktif();
        $periodes = $this->query($request)->distinct()->orderByDesc('periode')->pluck('periode');
        if (! $periodes->contains($periodeAktif)) {
            $periodes = $periodes->prepend($periodeAktif);
        }

        $dosensQuery = Dosen::with('prodi')->aktif();
        if ($prodiId = $request->user()->prodi_id) {
            $dosensQuery->where('dosens.prodi_id', $prodiId);
        }
        $dosens = $dosensQuery->get();
        if ($dosens->isEmpty() && $request->user()->prodi?->fakultas) {
            $dosens = Dosen::with('prodi')->aktif()->where('prodis.fakultas', $request->user()->prodi->fakultas)->get();
        }

        return view('kaprodi.index', [
            'tab' => $tab,
            'periode' => $periode,
            'ba' => $ba,
            'jenis' => $jenis,
            'group' => $group,
            'sort' => $sort,
            'cari' => $cari,
            'jenisCounts' => $jenisCounts,
            'periodes' => $periodes,
            'list' => $list,
            'dosens' => $dosens,
            'nPerlu' => (clone $base)->where('status', 'terverifikasi')->count(),
            'nDraf' => (clone $base)->where('status', 'terverifikasi')->whereNotNull('tanggal_ujian')->count(),
            'nJadwal' => (clone $jadwalBase)->count(),
            'nBaSudah' => (clone $jadwalBase)->whereNotNull('hasil_status')->count(),
            'nBaBelum' => (clone $jadwalBase)->whereNull('hasil_status')->count(),
            'nBelumKunci' => (clone $jadwalBase)->whereNull('dokumen_jadwal')->count(),
            'dokumenList' => (clone $jadwalBase)->whereNotNull('dokumen_jadwal')->distinct()->orderBy('dokumen_jadwal')->pluck('dokumen_jadwal'),
            'tanggalPenting' => $request->user()->prodi_id
                ? Setting::tanggalPentingUntuk($request->user()->prodi_id)
                : Setting::tanggalPenting(),
            'tanggalCetak' => Setting::tanggalCetakUntuk($request->user()->prodi_id) ?: now()->format('Y-m-d'),
            'tanggalDefault' => $this->tanggalJadwalTerakhir($request),
        ]);
    }

    private function tanggalJadwalTerakhir(Request $request): ?string
    {
        $tgl = $this->query($request)
            ->whereNotNull('tanggal_ujian')
            ->latest('updated_at')
            ->latest('id')
            ->value('tanggal_ujian');

        return $tgl ? \Illuminate\Support\Carbon::parse($tgl)->format('Y-m-d') : null;
    }

    public function edit(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAkses($request, $pendaftaran);

        $pendaftaran->load(['prodi', 'pembimbing.prodi', 'pembimbing2.prodi', 'ketuaPenguji', 'penguji', 'penguji2']);

        $excludeIds = array_filter([$pendaftaran->dosen_pembimbing_id, $pendaftaran->dosen_pembimbing_2_id]);

        $dosensQuery = Dosen::with('prodi')
            ->aktif()
            ->whereNotIn('dosens.id', $excludeIds)
            ->where('dosens.prodi_id', $pendaftaran->prodi_id);

        $dosens = $dosensQuery->get();
        if ($dosens->isEmpty() && $pendaftaran->prodi?->fakultas) {
            $dosens = Dosen::with('prodi')
                ->aktif()
                ->whereNotIn('dosens.id', $excludeIds)
                ->where('prodis.fakultas', $pendaftaran->prodi->fakultas)
                ->get();
        }

        return view('kaprodi.jadwal', [
            'p' => $pendaftaran,
            'dosens' => $dosens,
            'tanggalDefault' => $this->tanggalJadwalTerakhir($request),
        ]);
    }

    public function simpan(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAkses($request, $pendaftaran);
        abort_if($pendaftaran->dokumen_jadwal !== null, 403, 'Jadwal sudah difinalkan permanen dan tidak dapat diubah.');

        $butuhDuaPenguji = Pendaftaran::butuhDuaPenguji($pendaftaran->jenis);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:500'],
            'dosen_penguji_id' => ['required', 'exists:dosens,id'],
            'dosen_penguji_2_id' => [
                'nullable',
                ...($butuhDuaPenguji ? ['required', 'different:dosen_penguji_id'] : []),
                'exists:dosens,id',
            ],
            'tanggal_ujian' => ['required', 'date'],
            'jam_ujian' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_ujian'],
            'ruang' => ['required', 'string', 'max:100'],
        ], [
            'dosen_penguji_2_id.required' => 'Dosen penguji 2 wajib dipilih untuk '.$pendaftaran->jenis.'.',
            'dosen_penguji_2_id.different' => 'Dosen penguji 2 tidak boleh sama dengan dosen penguji 1.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ], [
            'judul' => 'judul seminar / skripsi',
            'dosen_penguji_id' => $butuhDuaPenguji ? 'dosen penguji 1' : 'dosen penguji',
            'dosen_penguji_2_id' => 'dosen penguji 2',
            'tanggal_ujian' => 'tanggal ujian',
            'jam_ujian' => 'jam ujian',
            'jam_selesai' => 'jam selesai',
        ]);

        if (! $butuhDuaPenguji) {
            $data['dosen_penguji_2_id'] = null;
        }

        $pembimbingIds = array_filter([$pendaftaran->dosen_pembimbing_id, $pendaftaran->dosen_pembimbing_2_id]);
        if (in_array((int) $data['dosen_penguji_id'], array_map('intval', $pembimbingIds), true)) {
            return back()->withInput()->with('edit_id', $pendaftaran->id)->withErrors(['dosen_penguji_id' => 'Penguji tidak boleh sama dengan dosen pembimbing.']);
        }
        if ($data['dosen_penguji_2_id'] && in_array((int) $data['dosen_penguji_2_id'], array_map('intval', $pembimbingIds), true)) {
            return back()->withInput()->with('edit_id', $pendaftaran->id)->withErrors(['dosen_penguji_2_id' => 'Dosen penguji 2 tidak boleh sama dengan dosen pembimbing.']);
        }

        $data['ketua_penguji_id'] = $pendaftaran->dosen_pembimbing_id;

        $data['jam_selesai'] = ($data['jam_selesai'] ?? null)
            ? $data['jam_selesai'].':00'
            : date('H:i:s', strtotime($data['jam_ujian']) + 1800);
        $data['jam_ujian'] .= ':00';

        // Cegah bentrok rentang waktu (overlap) dengan jadwal/draf lain pada tanggal yang sama.
        $dosenTerlibat = array_values(array_unique(array_filter([
            (int) $pendaftaran->dosen_pembimbing_id,
            (int) $data['dosen_penguji_id'],
            ! empty($data['dosen_penguji_2_id']) ? (int) $data['dosen_penguji_2_id'] : null,
        ])));

        $kandidatTanggal = Pendaftaran::where('id', '!=', $pendaftaran->id)
            ->whereIn('status', ['terverifikasi', 'terjadwal'])
            ->whereNotNull('tanggal_ujian')
            ->whereNotNull('jam_ujian')
            ->whereDate('tanggal_ujian', $data['tanggal_ujian'])
            ->get();

        $bentrok = $kandidatTanggal->first(function (Pendaftaran $lain) use ($data, $dosenTerlibat) {
            $mulaiLain = substr((string) $lain->jam_ujian, 0, 5).':00';
            $selesaiLain = ($lain->jamSelesaiSingkat() ?? date('H:i', strtotime($mulaiLain) + 1800)).':00';

            $overlapWaktu = $mulaiLain < $data['jam_selesai'] && $selesaiLain > $data['jam_ujian'];
            if (! $overlapWaktu) {
                return false;
            }

            if (mb_strtolower(trim((string) $lain->ruang)) === mb_strtolower(trim((string) $data['ruang']))) {
                return true;
            }

            $dosenLain = array_filter([
                (int) $lain->dosen_pembimbing_id,
                (int) $lain->ketua_penguji_id,
                (int) $lain->dosen_penguji_id,
                (int) $lain->dosen_penguji_2_id,
            ]);

            return ! empty(array_intersect($dosenTerlibat, $dosenLain));
        });

        if ($bentrok) {
            return back()->withInput()->with('edit_id', $pendaftaran->id)->withErrors(['jam_ujian' => "Bentrok dengan jadwal {$bentrok->nama} ({$bentrok->nim}) pukul {$bentrok->waktuUjian()} di {$bentrok->ruang}: waktu, ruang, atau penguji bertabrakan."]);
        }

        $judulLama = $pendaftaran->judul;
        $sudahFinal = $pendaftaran->status === 'terjadwal';
        $pendaftaran->update($data + ['dijadwalkan_oleh' => $request->user()->id]);

        $catatanJudul = $judulLama !== $data['judul'] ? ' (judul diperbarui)' : '';
        AuditLog::catat(
            'simpan_jadwal',
            "Menyimpan jadwal {$pendaftaran->jenis} {$pendaftaran->nama} ({$pendaftaran->nim}) pada {$data['tanggal_ujian']} ruang {$data['ruang']}{$catatanJudul}.",
            $pendaftaran
        );

        if ($sudahFinal) {
            $this->kirimNotifikasiTerjadwal($pendaftaran);
        AuditLog::catat('publish_jadwal', "Mempublish jadwal {$pendaftaran->jenis} {$pendaftaran->nama} ({$pendaftaran->nim}) sebagai Dokumen #{$nextDok}.", $pendaftaran);

            return redirect()->route('kaprodi.index', ['tab' => 'terjadwal'])->with('ok', 'Perubahan jadwal '.$pendaftaran->nama.' tersimpan dan notifikasi dikirim ulang.');
        }

        return redirect()->route('kaprodi.index')->with('ok', 'Draf jadwal '.$pendaftaran->nama.' tersimpan (belum dipublish). Klik Publish jika sudah siap.');
    }

    public function finalkan(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAkses($request, $pendaftaran);
        abort_unless($pendaftaran->tanggal_ujian && $pendaftaran->dosen_penguji_id, 422, 'Atur jadwal terlebih dahulu sebelum memfinalkan.');

        $nextDok = (int) $this->query($request)->max('dokumen_jadwal') + 1;
        $pendaftaran->update([
            'status' => 'terjadwal',
            'dijadwalkan_oleh' => $request->user()->id,
            'dokumen_jadwal' => $nextDok,
        ]);
        $this->kirimNotifikasiTerjadwal($pendaftaran);
        AuditLog::catat('publish_jadwal', "Mempublish jadwal {$pendaftaran->jenis} {$pendaftaran->nama} ({$pendaftaran->nim}) sebagai Dokumen #{$nextDok}.", $pendaftaran);

        return redirect()->route('kaprodi.index', ['tab' => 'terjadwal'])->with('ok', 'Jadwal '.$pendaftaran->nama.' berhasil dipublish sebagai Dokumen #'.$nextDok.' (final permanen) dan notifikasi dikirim.');
    }

    public function tarik(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAkses($request, $pendaftaran);
        abort_if($pendaftaran->dokumen_jadwal !== null, 403, 'Jadwal sudah difinalkan permanen dan tidak dapat ditarik.');
        abort_unless($pendaftaran->status === 'terjadwal', 422);

        $pendaftaran->update(['status' => 'terverifikasi']);
        AuditLog::catat('tarik_jadwal', "Menarik jadwal {$pendaftaran->nama} ({$pendaftaran->nim}) kembali ke draf.", $pendaftaran);

        return redirect()->route('kaprodi.index')->with('ok', 'Jadwal '.$pendaftaran->nama.' ditarik kembali ke draf.');
    }

    public function hapusJadwal(Request $request, Pendaftaran $pendaftaran)
    {
        $this->cekAkses($request, $pendaftaran);
        abort_if($pendaftaran->dokumen_jadwal !== null, 403, 'Jadwal sudah difinalkan permanen dan tidak dapat dihapus.');

        $pendaftaran->update([
            'status' => 'terverifikasi',
            'dosen_penguji_id' => null,
            'dosen_penguji_2_id' => null,
            'ketua_penguji_id' => null,
            'tanggal_ujian' => null,
            'jam_ujian' => null,
            'jam_selesai' => null,
            'ruang' => null,
            'dijadwalkan_oleh' => null,
        ]);
        AuditLog::catat('hapus_jadwal', "Menghapus jadwal {$pendaftaran->nama} ({$pendaftaran->nim}).", $pendaftaran);

        return redirect()->route('kaprodi.index')->with('ok', 'Jadwal '.$pendaftaran->nama.' berhasil dihapus.');
    }

    public function finalkanSemua(Request $request)
    {
        $kirimEmail = $request->boolean('kirim_email', true);
        $ids = array_filter((array) $request->input('ids', []));

        $q = $this->query($request)
            ->where('status', 'terverifikasi')
            ->whereNotNull('tanggal_ujian')
            ->whereNotNull('dosen_penguji_id');

        if (! empty($ids)) {
            $q->whereIn('id', $ids);
        }

        $draf = $q->get();
        $nextDok = $draf->isNotEmpty() ? ((int) $this->query($request)->max('dokumen_jadwal') + 1) : null;

        foreach ($draf as $p) {
            $p->update([
                'status' => 'terjadwal',
                'dijadwalkan_oleh' => $request->user()->id,
                'dokumen_jadwal' => $nextDok,
            ]);
            if ($kirimEmail) {
                $this->kirimNotifikasiTerjadwal($p);
            }
        }

        if ($draf->isNotEmpty()) {
            AuditLog::catat('publish_jadwal', "Mempublish {$draf->count()} jadwal sebagai Dokumen #{$nextDok}.", null, $request->user()->prodi_id);
        }

        $infoDok = $nextDok ? ' sebagai Dokumen #'.$nextDok.' (final permanen)' : '';
        $pesan = $kirimEmail
            ? $draf->count().' jadwal berhasil dipublish'.$infoDok.' dan dinotifikasikan ke email.'
            : $draf->count().' jadwal berhasil dipublish'.$infoDok.' tanpa mengirim email.';

        return redirect()->route('kaprodi.index', ['tab' => 'terjadwal'])->with('ok', $pesan);
    }

    public function kunciJadwal(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));

        $q = $this->query($request)
            ->where('status', 'terjadwal')
            ->whereNull('dokumen_jadwal');

        if (! empty($ids)) {
            $q->whereIn('id', $ids);
        }

        $belum = $q->get();

        if ($belum->isEmpty()) {
            return back()->with('ok', 'Semua jadwal sudah difinalkan permanen.');
        }

        $nextDok = (int) $this->query($request)->max('dokumen_jadwal') + 1;
        foreach ($belum as $p) {
            $p->update(['dokumen_jadwal' => $nextDok]);
        }

        return redirect()->route('kaprodi.index', ['tab' => 'terjadwal'])
            ->with('ok', $belum->count().' jadwal berhasil dikunci sebagai Dokumen #'.$nextDok.' (final permanen). Jadwal susulan berikutnya akan menjadi dokumen baru.');
    }

    public function tarikSemua(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));

        $q = $this->query($request)
            ->where('status', 'terjadwal')
            ->whereNull('dokumen_jadwal');

        if (! empty($ids)) {
            $q->whereIn('id', $ids);
        }

        $jumlah = $q->update(['status' => 'terverifikasi']);

        return redirect()->route('kaprodi.index')->with('ok', $jumlah.' jadwal ditarik kembali ke draf.');
    }

    private function kirimNotifikasiTerjadwal(Pendaftaran $pendaftaran): void
    {
        $fresh = $pendaftaran->fresh(['prodi', 'pembimbing', 'pembimbing2', 'ketuaPenguji', 'penguji', 'penguji2']);
        $pendaftaran->user->notify(new StatusPendaftaran($fresh));

        try {
            $admins = User::where('role', 'admin')
                ->get()
                ->filter(fn (User $admin) => $admin->bisaAksesProdi($fresh->prodi_id));
            Notification::send($admins, new NotifikasiPetugas($fresh, 'terjadwal'));

            $dosenIds = array_values(array_unique(array_filter([
                $fresh->dosen_pembimbing_id,
                $fresh->dosen_pembimbing_2_id,
                $fresh->ketua_penguji_id,
                $fresh->dosen_penguji_id,
                $fresh->dosen_penguji_2_id,
            ])));
            if ($dosenIds) {
                $dosenUsers = User::whereIn('dosen_id', $dosenIds)->get();
                if ($dosenUsers->isNotEmpty()) {
                    Notification::send($dosenUsers, new NotifikasiPetugas($fresh, 'jadwal_dosen'));
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function cetakJadwal(Request $request)
    {
        $periode = $request->query('periode', '');
        $dokumen = $request->query('dokumen', '');
        $jenis = $request->query('jenis', '');
        $isDraf = $dokumen === 'draf';

        $q = $isDraf
            ? $this->query($request)->where('status', 'terverifikasi')->whereNotNull('tanggal_ujian')->whereNotNull('dosen_penguji_id')
            : $this->query($request)->where('status', 'terjadwal');

        if ($periode !== '') {
            $q->where('periode', $periode);
        }

        if ($jenis !== '' && in_array($jenis, Pendaftaran::daftarJenis(), true)) {
            $q->where('jenis', $jenis);
        }

        if (! $isDraf) {
            if ($dokumen === 'baru') {
                $q->whereNull('dokumen_jadwal');
            } elseif ($dokumen !== '' && is_numeric($dokumen)) {
                $q->where('dokumen_jadwal', (int) $dokumen);
            } elseif ((clone $q)->whereNull('dokumen_jadwal')->exists()) {
                $q->whereNull('dokumen_jadwal');
            } elseif ($maxDok = (clone $q)->max('dokumen_jadwal')) {
                $q->where('dokumen_jadwal', $maxDok);
            }
        }

        return view('cetak.jadwal', [
            'list' => $q->orderBy('tanggal_ujian')->orderBy('ruang')->orderBy('jam_ujian')->get(),
            'prodi' => $request->user()->prodi,
            'periode' => $periode ?: Setting::periodeAktif(),
            'jenis' => $jenis,
            'kaprodi' => $request->user(),
            'tanggalTtd' => $request->query('tanggal_ttd') ?: Setting::tanggalCetakUntuk($request->user()->prodi_id),
            'isDraf' => $isDraf,
        ]);
    }

    public function simpanTanggalCetak(Request $request)
    {
        $data = $request->validate([
            'tanggal_ttd' => ['required', 'date'],
        ]);

        Setting::simpanTanggalCetak($request->user()->prodi_id, $data['tanggal_ttd']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'tanggal_ttd' => $data['tanggal_ttd']]);
        }

        return back()->with('ok', 'Tanggal cetak jadwal diperbarui.');
    }

    private function cekAkses(Request $request, Pendaftaran $p): void
    {
        abort_unless(in_array($p->status, ['terverifikasi', 'terjadwal']), 404);
        $prodi = $request->user()->prodi_id;
        abort_if($prodi && $p->prodi_id !== $prodi, 403);
    }

    // ---------- Rekap mahasiswa bimbingan seluruh dosen ----------
    public function bimbingan(Request $request)
    {
        $prodiId = $request->user()->prodi_id;
        $periode = $request->query('periode', '');
        $dosenId = $request->query('dosen_id', '');

        $base = Pendaftaran::with(['prodi', 'pembimbing', 'pembimbing2', 'penguji', 'penguji2', 'beritaAcaraOleh'])
            ->when($prodiId, fn ($q) => $q->where('prodi_id', $prodiId))
            ->when($periode !== '', fn ($q) => $q->where('periode', $periode));

        $semua = (clone $base)->latest('updated_at')->get();

        $list = $dosenId !== ''
            ? $semua->filter(fn ($p) => (string) $p->dosen_pembimbing_id === (string) $dosenId || (string) $p->dosen_pembimbing_2_id === (string) $dosenId)->values()
            : $semua;

        $dosensQuery = Dosen::with('prodi')->aktif();
        if ($prodiId) {
            $dosensQuery->where('dosens.prodi_id', $prodiId);
        }
        $dosens = $dosensQuery->get();

        $rekap = $dosens->map(function (Dosen $d) use ($semua) {
            $jumlah = $semua->filter(fn ($p) => $p->dosen_pembimbing_id === $d->id || $p->dosen_pembimbing_2_id === $d->id)->count();

            return ['dosen' => $d, 'jumlah' => $jumlah];
        });

        $periodeAktif = Setting::periodeAktif();
        $periodes = $this->query($request)->distinct()->orderByDesc('periode')->pluck('periode');
        if (! $periodes->contains($periodeAktif)) {
            $periodes = $periodes->prepend($periodeAktif);
        }

        return view('kaprodi.bimbingan', [
            'list' => $list,
            'dosens' => $dosens,
            'rekap' => $rekap,
            'periode' => $periode,
            'periodes' => $periodes,
            'dosenId' => $dosenId,
        ]);
    }

    public function exportSeminar(Request $request)
    {
        $periode = $request->query('periode', '');
        $jenis = $request->query('jenis', '');
        $tab = $request->query('tab', 'terjadwal');
        $cari = trim((string) $request->query('cari', ''));

        $q = $this->query($request);
        if ($tab === 'terjadwal') {
            $q->where('status', 'terjadwal');
        } else {
            $q->where('status', 'terverifikasi');
        }
        if ($periode !== '') {
            $q->where('periode', $periode);
        }
        if ($jenis !== '') {
            $q->where('jenis', $jenis);
        }
        if ($cari !== '') {
            $q->where(fn ($w) => $w->where('nama', 'like', "%$cari%")
                ->orWhere('nim', 'like', "%$cari%")
                ->orWhere('judul', 'like', "%$cari%"));
        }

        $rows = $q->orderBy('tanggal_ujian')->orderBy('jam_ujian')->get();
        $filename = 'rekap-jadwal-prodi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No', 'NIM', 'Nama Mahasiswa', 'Program Studi', 'Jenis Seminar', 'Periode', 'Judul',
                'Pembimbing 1', 'Pembimbing 2', 'Ketua Penguji', 'Dosen Penguji 1', 'Dosen Penguji 2',
                'Tanggal Ujian', 'Waktu', 'Ruang', 'Hasil Ujian', 'Nilai Huruf', 'Nilai Angka',
            ]);
            foreach ($rows as $i => $p) {
                fputcsv($out, [
                    $i + 1, $p->nim, $p->nama, $p->prodi?->nama, $p->jenis, $p->periode, $p->judul,
                    $p->pembimbing?->nama, $p->pembimbing2?->nama, $p->namaKetuaPenguji(),
                    $p->penguji?->nama, $p->penguji2?->nama,
                    $p->tanggal_ujian?->format('Y-m-d'), $p->waktuUjian(), $p->ruang,
                    $p->hasil_status, $p->hasil_nilai, $p->nilai_angka,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportBimbingan(Request $request)
    {
        $prodiId = $request->user()->prodi_id;
        $periode = $request->query('periode', '');

        $semua = Pendaftaran::with(['prodi'])
            ->when($prodiId, fn ($q) => $q->where('prodi_id', $prodiId))
            ->when($periode !== '', fn ($q) => $q->where('periode', $periode))
            ->get();

        $dosensQuery = Dosen::with('prodi')->aktif();
        if ($prodiId) {
            $dosensQuery->where('dosens.prodi_id', $prodiId);
        }
        $dosens = $dosensQuery->get();

        $filename = 'rekap-beban-dosen-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($dosens, $semua) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'Nama Dosen', 'NUPTK', 'Program Studi', 'Membimbing 1', 'Membimbing 2', 'Total Bimbingan', 'Menguji (Ketua/Penguji)']);
            foreach ($dosens as $i => $d) {
                $b1 = $semua->where('dosen_pembimbing_id', $d->id)->count();
                $b2 = $semua->where('dosen_pembimbing_2_id', $d->id)->count();
                $uji = $semua->filter(fn ($p) => $p->status === 'terjadwal' && in_array($d->id, array_filter([
                    $p->ketua_penguji_id,
                    $p->dosen_penguji_id,
                    $p->dosen_penguji_2_id,
                ]), true))->count();

                fputcsv($out, [$i + 1, $d->nama, $d->nidn, $d->prodi?->nama, $b1, $b2, $b1 + $b2, $uji]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ---------- Data dosen ----------
    public function dosen(Request $request)
    {
        $q = Dosen::with('prodi')
            ->leftJoin('prodis', 'prodis.id', '=', 'dosens.prodi_id')
            ->select('dosens.*')
            ->orderByDesc('dosens.aktif')
            ->orderBy('prodis.nama')
            ->orderBy('dosens.nama');

        if ($prodi = $request->user()->prodi_id) {
            $q->where('dosens.prodi_id', $prodi);
        }

        return view('kaprodi.dosen', ['dosens' => $q->get()]);
    }

    public function tambahDosen(Request $request)
    {
        $data = $request->validate(['nama' => ['required', 'string', 'max:255'], 'nidn' => ['nullable', 'string', 'max:20']]);
        Dosen::create($data + ['prodi_id' => $request->user()->prodi_id]);

        return back()->with('ok', 'Dosen ditambahkan.');
    }

    public function toggleDosen(Request $request, Dosen $dosen)
    {
        $prodi = $request->user()->prodi_id;
        abort_if($prodi && $dosen->prodi_id !== $prodi, 403);

        $dosen->update(['aktif' => ! $dosen->aktif]);

        return back()->with('ok', $dosen->nama.($dosen->aktif ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    // ---------- Pedoman seminar ----------
    public function pedoman(Request $request)
    {
        $prodiId = $request->user()->prodi_id;
        $list = Pedoman::with('prodi')
            ->when($prodiId, fn ($q) => $q->where('prodi_id', $prodiId))
            ->latest()
            ->get();

        return view('kaprodi.pedoman', ['list' => $list]);
    }

    public function tambahPedoman(Request $request)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip', 'max:20480'],
        ], [
            'file.mimes' => 'File pedoman harus berupa PDF, Word, Excel, PowerPoint, atau ZIP.',
            'file.max' => 'Ukuran file pedoman maksimal 20 MB.',
        ], [
            'judul' => 'judul pedoman',
            'keterangan' => 'keterangan',
            'file' => 'file pedoman',
        ]);

        $prodiId = $request->user()->prodi_id;
        $uploaded = $request->file('file');
        $path = $uploaded->store('pedoman/'.($prodiId ?? 'umum'), 'local');

        Pedoman::create([
            'prodi_id' => $prodiId,
            'user_id' => $request->user()->id,
            'judul' => trim($data['judul']),
            'keterangan' => isset($data['keterangan']) ? trim($data['keterangan']) : null,
            'file_path' => $path,
            'nama_file' => $uploaded->getClientOriginalName(),
        ]);

        return back()->with('ok', 'Pedoman berhasil diunggah dan siap diunduh mahasiswa.');
    }

    public function hapusPedoman(Request $request, Pedoman $pedoman)
    {
        $prodi = $request->user()->prodi_id;
        abort_if($prodi && $pedoman->prodi_id !== $prodi, 403);

        Storage::disk('local')->delete($pedoman->file_path);
        $pedoman->delete();

        return back()->with('ok', 'Pedoman dihapus.');
    }

    public function unduhPedoman(Request $request, Pedoman $pedoman)
    {
        $user = $request->user();
        if ($user->isRole('mahasiswa') && $pedoman->prodi_id && $user->prodi_id !== $pedoman->prodi_id) {
            abort(403, 'Pedoman ini khusus untuk program studi lain.');
        }

        abort_unless(Storage::disk('local')->exists($pedoman->file_path), 404, 'File pedoman tidak ditemukan.');

        return Storage::disk('local')->download($pedoman->file_path, $pedoman->nama_file);
    }

    public function lihatTtd(Request $request)
    {
        $path = $request->user()->ttd_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function simpanTtd(Request $request)
    {
        $request->validate([
            'ttd' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'ttd.image' => 'Scan tanda tangan harus berupa file gambar (PNG, JPG, atau WEBP).',
            'ttd.mimes' => 'Format scan tanda tangan harus PNG, JPG, atau WEBP.',
            'ttd.max' => 'Ukuran scan tanda tangan maksimal 2 MB.',
        ], [
            'ttd' => 'scan tanda tangan',
        ]);

        $user = $request->user();
        if ($user->ttd_path) {
            Storage::disk('local')->delete($user->ttd_path);
        }

        $path = $request->file('ttd')->store('ttd-kaprodi', 'local');
        $user->update(['ttd_path' => $path]);

        return back()->with('ok', 'Scan tanda tangan berhasil disimpan dan akan tampil saat cetak jadwal.');
    }

    public function hapusTtd(Request $request)
    {
        $user = $request->user();
        if ($user->ttd_path) {
            Storage::disk('local')->delete($user->ttd_path);
            $user->update(['ttd_path' => null]);
        }

        return back()->with('ok', 'Scan tanda tangan dihapus.');
    }
}
