<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Pendaftaran;
use App\Models\Setting;
use Illuminate\Http\Request;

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
}
