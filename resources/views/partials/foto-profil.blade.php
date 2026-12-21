@php $fotoUrl = $user->fotoUrl(); @endphp
<div class="card" style="max-width:560px">
    <h2 style="margin:0 0 6px">Foto Profil</h2>
    <p class="muted" style="margin:0 0 14px">Format JPG, PNG, atau WEBP (maks. 2 MB). Foto tampil di header dan ruang chat.</p>

    <div class="baris" style="gap:16px;align-items:center;margin-bottom:14px">
        @if ($fotoUrl)
            <img src="{{ $fotoUrl }}" alt="{{ $user->name }}" style="width:76px;height:76px;border-radius:999px;object-fit:cover;border:2px solid var(--biru);flex-shrink:0">
        @else
            <div style="width:76px;height:76px;border-radius:999px;background:#e0f2fe;color:var(--biru);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:24px;border:2px solid #bae6fd;flex-shrink:0">
                {{ $user->inisial() }}
            </div>
        @endif
        <div style="flex:1;min-width:0">
            <div style="font-weight:700">{{ $user->name }}</div>
            <div class="muted" style="font-size:13px">{{ \App\Models\User::ROLES[$user->role] ?? ucfirst($user->role) }}@if($user->prodi) · {{ $user->prodi->nama }}@endif</div>
        </div>
    </div>

    <form method="POST" action="{{ route('akun.foto.simpan') }}" enctype="multipart/form-data">
        @csrf
        <label for="foto_profil_input" style="margin-top:0">Pilih Foto Profil</label>
        <input id="foto_profil_input" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
        <div class="baris" style="margin-top:12px;gap:8px">
            <button>{{ $fotoUrl ? 'Ganti Foto Profil' : 'Simpan Foto Profil' }}</button>
        </div>
    </form>

    @if ($fotoUrl)
        <form method="POST" action="{{ route('akun.foto.hapus') }}" onsubmit="return confirm('Hapus foto profil saat ini?')" style="margin-top:10px">
            @csrf @method('DELETE')
            <button class="merah kecil">Hapus Foto Profil</button>
        </form>
    @endif
</div>
