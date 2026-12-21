<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Models\Pesan;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $kontaks = $this->kontakUntuk($user);
        $denganId = (int) $request->query('dengan');

        $lawan = $denganId
            ? ($kontaks->firstWhere('id', $denganId) ?? User::where('id', $denganId)->where('id', '!=', $user->id)->first())
            : null;

        if ($lawan && ! $kontaks->contains('id', $lawan->id)) {
            $kontaks->prepend($lawan);
        }

        // Ambil pesan terakhir & jumlah belum dibaca untuk setiap kontak
        $unreadPerPengirim = Pesan::where('penerima_id', $user->id)
            ->whereNull('dibaca_pada')
            ->selectRaw('pengirim_id, count(*) as n')
            ->groupBy('pengirim_id')
            ->pluck('n', 'pengirim_id');

        $semuaPesanUser = Pesan::where(fn ($q) => $q->where('pengirim_id', $user->id)->orWhere('penerima_id', $user->id))
            ->latest('id')
            ->get();

        $pesanTerakhir = [];
        foreach ($semuaPesanUser as $ps) {
            $otherId = $ps->pengirim_id === $user->id ? $ps->penerima_id : $ps->pengirim_id;
            if (! isset($pesanTerakhir[$otherId])) {
                $pesanTerakhir[$otherId] = $ps;
            }
        }

        // Urutkan kontak: yang punya pesan terbaru di atas
        $kontaks = $kontaks->sortByDesc(fn ($k) => $pesanTerakhir[$k->id]->id ?? 0)->values();

        $pesans = collect();
        if ($lawan) {
            Pesan::where('pengirim_id', $lawan->id)
                ->where('penerima_id', $user->id)
                ->whereNull('dibaca_pada')
                ->update(['dibaca_pada' => now()]);

            $unreadPerPengirim->forget($lawan->id);

            $pesans = $this->ambilPercakapan($user->id, $lawan->id);
        }

        return view('chat.index', [
            'kontaks' => $kontaks,
            'lawan' => $lawan,
            'pesans' => $pesans,
            'unreadPerPengirim' => $unreadPerPengirim,
            'pesanTerakhir' => $pesanTerakhir,
        ]);
    }

    public function pesan(Request $request, User $lawan)
    {
        $user = $request->user();
        abort_if($lawan->id === $user->id, 404);

        Pesan::where('pengirim_id', $lawan->id)
            ->where('penerima_id', $user->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        $items = $this->ambilPercakapan($user->id, $lawan->id)->map(fn (Pesan $p) => [
            'id' => $p->id,
            'sendiri' => $p->pengirim_id === $user->id,
            'isi' => $p->isi,
            'waktu' => $p->created_at->format('H:i'),
            'tanggal' => $p->created_at->translatedFormat('j M Y'),
            'dibaca' => (bool) $p->dibaca_pada,
        ]);

        return response()->json(['pesans' => $items]);
    }

    public function kirim(Request $request, User $lawan)
    {
        $user = $request->user();
        abort_if($lawan->id === $user->id, 422);

        $data = $request->validate([
            'isi' => ['required', 'string', 'max:2000'],
        ], [
            'isi.required' => 'Pesan tidak boleh kosong.',
        ]);

        $pesan = Pesan::create([
            'pengirim_id' => $user->id,
            'penerima_id' => $lawan->id,
            'isi' => trim($data['isi']),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => [
                    'id' => $pesan->id,
                    'sendiri' => true,
                    'isi' => $pesan->isi,
                    'waktu' => $pesan->created_at->format('H:i'),
                    'tanggal' => $pesan->created_at->translatedFormat('j M Y'),
                    'dibaca' => false,
                ],
            ]);
        }

        return redirect()->route('chat.index', ['dengan' => $lawan->id]);
    }

    private function ambilPercakapan(int $userA, int $userB)
    {
        return Pesan::where(fn ($q) => $q
            ->where(fn ($w) => $w->where('pengirim_id', $userA)->where('penerima_id', $userB))
            ->orWhere(fn ($w) => $w->where('pengirim_id', $userB)->where('penerima_id', $userA)))
            ->orderBy('id')
            ->limit(150)
            ->get();
    }

    private function kontakUntuk(User $user)
    {
        $ids = collect();

        // Siapa saja yang sudah pernah chat dengan user ini
        $ids = $ids->merge(
            Pesan::where('pengirim_id', $user->id)->pluck('penerima_id')
        )->merge(
            Pesan::where('penerima_id', $user->id)->pluck('pengirim_id')
        );

        if ($user->isRole('mahasiswa')) {
            $ids = $ids->merge(User::where('role', 'admin')->pluck('id'));

            $prodiIds = collect([$user->prodi_id])
                ->merge($user->pendaftarans()->pluck('prodi_id'))
                ->filter()
                ->unique();

            $kaprodiQuery = User::where('role', 'kaprodi');
            if ($prodiIds->isNotEmpty()) {
                $kaprodiQuery->where(fn ($w) => $w->whereIn('prodi_id', $prodiIds)->orWhereNull('prodi_id'));
            }
            $kaprodiIds = $kaprodiQuery->pluck('id');
            if ($kaprodiIds->isEmpty()) {
                $kaprodiIds = User::where('role', 'kaprodi')->pluck('id');
            }
            $ids = $ids->merge($kaprodiIds);

            $dosenIds = $user->pendaftarans()
                ->get(['dosen_pembimbing_id', 'dosen_pembimbing_2_id'])
                ->flatMap(fn ($p) => [$p->dosen_pembimbing_id, $p->dosen_pembimbing_2_id])
                ->filter()
                ->unique();
            if ($dosenIds->isNotEmpty()) {
                $dosens = \App\Models\Dosen::whereIn('id', $dosenIds)->get();
                $nidns = $dosens->pluck('nidn')->filter()->values();
                $namas = $dosens->pluck('nama')->filter()->values();
                $ids = $ids->merge(
                    User::where(function ($q) use ($dosenIds, $nidns, $namas) {
                        $q->whereIn('dosen_id', $dosenIds);
                        if ($nidns->isNotEmpty()) {
                            $q->orWhereIn('nidn', $nidns);
                        }
                        if ($namas->isNotEmpty()) {
                            $q->orWhereIn('name', $namas);
                        }
                    })->pluck('id')
                );
            }
        } elseif ($user->isRole('dosen')) {
            $dosenId = $user->effectiveDosenId();
            if ($dosenId) {
                $mhsIds = Pendaftaran::where('dosen_pembimbing_id', $dosenId)
                    ->orWhere('dosen_pembimbing_2_id', $dosenId)
                    ->pluck('user_id');
                $ids = $ids->merge($mhsIds);
            }
            $ids = $ids->merge(User::where('role', 'admin')->pluck('id'));
            $ids = $ids->merge(
                User::where('role', 'kaprodi')
                    ->when($user->prodi_id, fn ($q) => $q->where('prodi_id', $user->prodi_id))
                    ->pluck('id')
            );
        } elseif ($user->isRole('kaprodi')) {
            $ids = $ids->merge(User::where('role', 'admin')->pluck('id'));
            $ids = $ids->merge(
                User::whereIn('role', ['dosen', 'mahasiswa'])
                    ->when($user->prodi_id, fn ($q) => $q->where('prodi_id', $user->prodi_id))
                    ->pluck('id')
            );
        } else {
            // Admin bisa chat dengan semua akun terverifikasi
            $ids = $ids->merge(User::whereNotNull('email_verified_at')->pluck('id'));
        }

        $uniqueIds = $ids->filter()->unique()->reject(fn ($id) => (int) $id === $user->id)->values();

        return User::with('prodi')
            ->whereIn('id', $uniqueIds)
            ->orderBy('role')
            ->orderBy('name')
            ->get();
    }
}
