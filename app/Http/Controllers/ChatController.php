<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Models\Pesan;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

        $items = $this->ambilPercakapan($user->id, $lawan->id)->map(fn (Pesan $p) => $this->formatPesan($p, $user->id));

        return response()->json(['pesans' => $items]);
    }

    public function kirim(Request $request, User $lawan)
    {
        $user = $request->user();
        abort_if($lawan->id === $user->id, 422);

        $data = $request->validate([
            'isi' => ['nullable', 'required_without:lampiran', 'string', 'max:2000'],
            'lampiran' => [
                'nullable',
                'file',
                'max:15360',
                'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,mp3,wav,ogg,m4a,webm,aac',
            ],
            'lampiran_tipe' => ['nullable', 'in:gambar,suara,file'],
        ], [
            'isi.required_without' => 'Pesan atau lampiran tidak boleh kosong.',
            'lampiran.mimes' => 'Format lampiran tidak didukung.',
            'lampiran.max' => 'Ukuran lampiran maksimal 15 MB.',
        ]);

        $lampiranPath = null;
        $lampiranNama = null;
        $lampiranTipe = null;

        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');
            $lampiranNama = $file->getClientOriginalName() ?: 'lampiran';
            $lampiranPath = $file->store("chat_lampiran/{$user->id}", 'local');

            $mime = (string) $file->getMimeType();
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $lampiranTipe = 'gambar';
            } elseif (($data['lampiran_tipe'] ?? null) === 'suara' || str_starts_with($mime, 'audio/') || in_array($ext, ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'webm'], true)) {
                $lampiranTipe = 'suara';
            } else {
                $lampiranTipe = 'file';
            }
        }

        $isi = isset($data['isi']) ? trim((string) $data['isi']) : '';

        $pesan = Pesan::create([
            'pengirim_id' => $user->id,
            'penerima_id' => $lawan->id,
            'isi' => $isi !== '' ? $isi : null,
            'lampiran_path' => $lampiranPath,
            'lampiran_nama' => $lampiranNama,
            'lampiran_tipe' => $lampiranTipe,
        ]);

        // Kirim notifikasi WA ke penerima jika tidak sedang aktif dalam 2 menit terakhir
        $sedangAktif = $lawan->last_seen_at && $lawan->last_seen_at->gt(now()->subMinutes(2));
        if (! $sedangAktif) {
            $nomorTujuan = $lawan->no_hp ?: ($lawan->isRole('mahasiswa') ? $lawan->pendaftaran?->no_hp : null);
            if ($nomorTujuan) {
                $ringkasan = $isi !== ''
                    ? mb_strimwidth($isi, 0, 180, '...')
                    : ('Mengirim lampiran: '.($lampiranNama ?: $lampiranTipe));
                $peranPengirim = User::ROLES[$user->role] ?? ucfirst((string) $user->role);
                $teksWa = "*[SISEMA - Pesan Chat Baru]*\n"
                    ."Dari: {$user->name} ({$peranPengirim})\n"
                    ."Pesan: {$ringkasan}\n"
                    .'Balas di: '.route('chat.index', ['dengan' => $user->id]);

                WhatsAppService::kirim($nomorTujuan, $teksWa);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => $this->formatPesan($pesan, $user->id),
            ]);
        }

        return redirect()->route('chat.index', ['dengan' => $lawan->id]);
    }

    public function lampiran(Request $request, Pesan $pesan)
    {
        $user = $request->user();
        abort_unless($pesan->pengirim_id === $user->id || $pesan->penerima_id === $user->id, 403);
        abort_unless($pesan->lampiran_path && Storage::disk('local')->exists($pesan->lampiran_path), 404);

        return Storage::disk('local')->response($pesan->lampiran_path, $pesan->lampiran_nama ?? basename($pesan->lampiran_path));
    }

    private function formatPesan(Pesan $p, int $userId): array
    {
        return [
            'id' => $p->id,
            'sendiri' => $p->pengirim_id === $userId,
            'isi' => $p->isi ?? '',
            'lampiran_url' => $p->lampiranUrl(),
            'lampiran_nama' => $p->lampiran_nama,
            'lampiran_tipe' => $p->lampiran_tipe,
            'waktu' => $p->created_at->format('H:i'),
            'tanggal' => $p->created_at->translatedFormat('j M Y'),
            'dibaca' => (bool) $p->dibaca_pada,
        ];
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
            $prodiIds = collect([$user->prodi_id])
                ->merge($user->pendaftarans()->pluck('prodi_id'))
                ->filter()
                ->unique();

            $adminIds = User::where('role', 'admin')
                ->get()
                ->filter(fn (User $admin) => $prodiIds->isEmpty() || $prodiIds->contains(fn ($pid) => $admin->bisaAksesProdi((int) $pid)))
                ->pluck('id');
            $ids = $ids->merge($adminIds);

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
            $ids = $ids->merge(
                User::where('role', 'admin')
                    ->get()
                    ->filter(fn (User $admin) => ! $user->prodi_id || $admin->bisaAksesProdi((int) $user->prodi_id))
                    ->pluck('id')
            );
            $ids = $ids->merge(
                User::where('role', 'kaprodi')
                    ->when($user->prodi_id, fn ($q) => $q->where('prodi_id', $user->prodi_id))
                    ->pluck('id')
            );
        } elseif ($user->isRole('kaprodi')) {
            $ids = $ids->merge(
                User::where('role', 'admin')
                    ->get()
                    ->filter(fn (User $admin) => ! $user->prodi_id || $admin->bisaAksesProdi((int) $user->prodi_id))
                    ->pluck('id')
            );
            $ids = $ids->merge(
                User::whereIn('role', ['dosen', 'mahasiswa'])
                    ->when($user->prodi_id, fn ($q) => $q->where('prodi_id', $user->prodi_id))
                    ->pluck('id')
            );
        } elseif ($user->isRole('admin')) {
            $adminProdiIds = $user->adminProdiIds();
            $ids = $ids->merge(
                User::whereNotNull('email_verified_at')
                    ->when(! empty($adminProdiIds), function ($q) use ($adminProdiIds) {
                        $q->where(function ($sub) use ($adminProdiIds) {
                            $sub->whereIn('prodi_id', $adminProdiIds)
                                ->orWhere('role', 'superadmin')
                                ->orWhere(function ($adm) use ($adminProdiIds) {
                                    $adm->where('role', 'admin')->whereNull('prodi_id')->whereNull('prodi_ids');
                                    foreach ($adminProdiIds as $pid) {
                                        $adm->orWhere(fn ($x) => $x->where('role', 'admin')->whereJsonContains('prodi_ids', (int) $pid));
                                    }
                                });
                        });
                    })
                    ->pluck('id')
            );
        } else {
            // Superadmin bisa chat dengan semua akun terverifikasi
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
