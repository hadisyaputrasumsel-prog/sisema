@php $st = $statusOverride ?? $p->status; @endphp
<span class="badge b-{{ ['menunggu' => 'kuning', 'dikembalikan' => 'merah', 'terverifikasi' => 'biru', 'terjadwal' => 'hijau'][$st] ?? 'abu' }}">{{ ['menunggu' => 'Menunggu verifikasi', 'dikembalikan' => 'Dikembalikan', 'terverifikasi' => 'Terverifikasi, menunggu jadwal', 'terjadwal' => 'Terjadwal'][$st] ?? $st }}</span>
