<div class="kop">
    <div class="logo">
        @if (file_exists(public_path('img/logo.png')))
            <img src="{{ asset('img/logo.png') }}" alt="Logo" style="height:72px">
        @else
            <i style="height:58px"></i><i style="height:70px"></i><i style="height:70px"></i><i style="height:58px"></i>
        @endif
    </div>
    <div class="teks">
        <div class="u">{{ config('sipsem.universitas') }}</div>
        <div class="f">{{ strtoupper($fakultas ?? ($prodi->fakultas ?? ($p->prodi->fakultas ?? config('sipsem.fakultas')))) }}</div>
        <div class="a">{{ config('sipsem.alamat') }}<br>{{ config('sipsem.kontak') }}</div>
    </div>
</div>
