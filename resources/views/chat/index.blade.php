@extends('layouts.app')
@section('title', 'Chat')
@section('content')
<style>
    .chat-shell{display:grid;grid-template-columns:290px minmax(0,1fr);grid-template-rows:minmax(0,1fr);border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;background:#fff;height:74vh;min-height:500px;max-height:760px}
    .chat-list{border-right:1px solid #e2e8f0;display:flex;flex-direction:column;background:#f8fafc;min-height:0;height:100%;overflow:hidden}
    .chat-search{padding:12px;border-bottom:1px solid #e2e8f0;background:#fff;flex-shrink:0}
    .chat-search input{margin:0}
    .chat-kontaks{flex:1;min-height:0;overflow-y:scroll;overscroll-behavior:contain;scrollbar-width:thin;-webkit-overflow-scrolling:touch}
    .chat-kontak{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;padding:11px 14px;border-bottom:1px solid #eef2f7;text-decoration:none;color:inherit;transition:background .12s}
    .chat-kontak:hover{background:#eff6ff;text-decoration:none}
    .chat-kontak.aktif{background:#e0f2fe;border-left:4px solid var(--biru)}
    .chat-room{display:flex;flex-direction:column;min-height:0;height:100%;overflow:hidden;background:#f1f5f9}
    .chat-head{padding:12px 16px;background:#fff;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;gap:10px;flex-shrink:0}
    .chat-back{display:none}
    .chat-msgs{flex:1;min-height:0;overflow-y:scroll;overscroll-behavior:contain;scrollbar-width:thin;-webkit-overflow-scrolling:touch;padding:16px;display:flex;flex-direction:column;gap:10px}
    .bubble{max-width:78%;padding:9px 13px;border-radius:14px;font-size:14px;line-height:1.45;word-wrap:break-word;box-shadow:0 1px 2px rgba(15,23,42,.08)}
    .bubble.sendiri{align-self:flex-end;background:#0b5a8a;color:#fff;border-bottom-right-radius:4px}
    .bubble.lawan{align-self:flex-start;background:#fff;color:#0f172a;border:1px solid #e2e8f0;border-bottom-left-radius:4px}
    .bubble-meta{font-size:11px;margin-top:4px;opacity:.78;text-align:right}
    .chat-form{padding:10px 12px;background:#fff;border-top:1px solid #e2e8f0;display:flex;gap:8px;align-items:center;flex-shrink:0}
    .chat-form input{margin:0;flex:1}
    .chat-empty{flex:1;display:flex;align-items:center;justify-content:center;padding:24px;text-align:center;color:#64748b}
    @media(max-width:768px){
        .chat-shell{grid-template-columns:1fr;height:calc(100vh - 150px);min-height:460px;max-height:none}
        .chat-shell.ada-room .chat-list{display:none}
        .chat-shell:not(.ada-room) .chat-room{display:none}
        .chat-back{display:inline-flex}
        .bubble{max-width:86%}
    }
</style>

<div class="chat-shell {{ $lawan ? 'ada-room' : '' }}">
    <div class="chat-list">
        <div class="chat-search">
            <input type="text" id="cari-kontak" placeholder="Cari nama / peran..." oninput="filterKontak(this.value)">
        </div>
        <div class="chat-kontaks" id="daftar-kontak">
            @forelse ($kontaks as $k)
                @php
                    $unread = $unreadPerPengirim[$k->id] ?? 0;
                    $last = $pesanTerakhir[$k->id] ?? null;
                @endphp
                <a href="{{ route('chat.index', ['dengan' => $k->id]) }}"
                   class="chat-kontak {{ $lawan && $lawan->id === $k->id ? 'aktif' : '' }}"
                   data-nama="{{ mb_strtolower($k->name.' '.\App\Models\User::ROLES[$k->role].' '.($k->prodi?->nama ?? '')) }}">
                    @if ($k->fotoUrl())
                        <img src="{{ $k->fotoUrl() }}" alt="{{ $k->name }}" style="width:36px;height:36px;border-radius:999px;object-fit:cover;flex-shrink:0;border:1px solid #cbd5e1">
                    @else
                        <div style="width:36px;height:36px;border-radius:999px;background:#e0f2fe;color:var(--biru);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0">{{ $k->inisial() }}</div>
                    @endif
                    <div style="min-width:0;flex:1">
                        <div style="font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $k->name }}</div>
                        <div class="muted" style="font-size:12px">{{ \App\Models\User::ROLES[$k->role] }}@if($k->prodi) · {{ $k->prodi->nama }}@endif</div>
                        @if ($last)
                            <div class="muted" style="font-size:12px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $last->pengirim_id === auth()->id() ? 'Anda: ' : '' }}{{ $last->isi }}</div>
                        @endif
                    </div>
                    @if ($unread > 0)
                        <span class="badge b-merah">{{ $unread }}</span>
                    @endif
                </a>
            @empty
                <div style="padding:20px;text-align:center" class="muted">Belum ada kontak chat tersedia.</div>
            @endforelse
        </div>
    </div>

    <div class="chat-room">
        @if ($lawan)
            <div class="chat-head">
                <a href="{{ route('chat.index') }}" class="btn sek kecil chat-back">&larr; Kontak</a>
                @if ($lawan->fotoUrl())
                    <img src="{{ $lawan->fotoUrl() }}" alt="{{ $lawan->name }}" style="width:38px;height:38px;border-radius:999px;object-fit:cover;flex-shrink:0;border:1px solid #cbd5e1">
                @else
                    <div style="width:38px;height:38px;border-radius:999px;background:#e0f2fe;color:var(--biru);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex-shrink:0">{{ $lawan->inisial() }}</div>
                @endif
                <div style="min-width:0">
                    <div style="font-weight:700;font-size:15px">{{ $lawan->name }}</div>
                    <div class="muted" style="font-size:12px">{{ \App\Models\User::ROLES[$lawan->role] }}@if($lawan->prodi) · {{ $lawan->prodi->nama }}@endif</div>
                </div>
            </div>
            <div class="chat-msgs" id="chat-msgs">
                @forelse ($pesans as $p)
                    <div class="bubble {{ $p->pengirim_id === auth()->id() ? 'sendiri' : 'lawan' }}">
                        <div>{{ $p->isi }}</div>
                        <div class="bubble-meta">
                            {{ $p->created_at->format('H:i') }}
                            @if ($p->pengirim_id === auth()->id())
                                · {{ $p->dibaca_pada ? '✓✓' : '✓' }}
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="chat-empty">Mulai percakapan dengan <b>{{ $lawan->name }}</b>.</div>
                @endforelse
            </div>
            <form method="POST" action="{{ route('chat.kirim', $lawan) }}" class="chat-form" id="form-kirim-chat" onsubmit="kirimChat(event)">
                @csrf
                <input type="text" name="isi" id="input-pesan-chat" placeholder="Tulis pesan..." autocomplete="off" required>
                <button id="btn-kirim-chat">Kirim</button>
            </form>
        @else
            <div class="chat-empty">
                <div>
                    <b style="font-size:16px;color:#0f172a">Ruang Chat SISEMA</b>
                    <div class="muted" style="margin-top:6px">Pilih kontak di sebelah kiri untuk mulai berkirim pesan.</div>
                </div>
            </div>
        @endif
    </div>
</div>

<script>
    function filterKontak(q) {
        const needle = (q || '').toLowerCase().trim();
        document.querySelectorAll('#daftar-kontak .chat-kontak').forEach(el => {
            el.style.display = (el.dataset.nama || '').includes(needle) ? 'flex' : 'none';
        });
    }

    @if ($lawan)
    const chatBox = document.getElementById('chat-msgs');
    if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    let lastRenderKey = '';

    function renderPesans(items) {
        if (!chatBox) return;
        const key = items.map(p => `${p.id}:${p.dibaca ? 1 : 0}`).join(',');
        if (key === lastRenderKey) return;
        lastRenderKey = key;

        const prevScrollTop = chatBox.scrollTop;
        const atBottom = chatBox.scrollHeight - chatBox.scrollTop - chatBox.clientHeight < 60;
        if (!items.length) {
            chatBox.innerHTML = '<div class="chat-empty">Mulai percakapan dengan <b>{{ e($lawan->name) }}</b>.</div>';
            return;
        }
        chatBox.innerHTML = items.map(p => `
            <div class="bubble ${p.sendiri ? 'sendiri' : 'lawan'}">
                <div>${escapeHtml(p.isi)}</div>
                <div class="bubble-meta">${escapeHtml(p.waktu)}${p.sendiri ? ' · ' + (p.dibaca ? '✓✓' : '✓') : ''}</div>
            </div>
        `).join('');
        if (atBottom) {
            chatBox.scrollTop = chatBox.scrollHeight;
        } else {
            chatBox.scrollTop = prevScrollTop;
        }
    }

    async function muatPesan() {
        try {
            const res = await fetch('{{ route('chat.pesan', $lawan, false) }}', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (Array.isArray(data.pesans)) renderPesans(data.pesans);
        } catch (e) {}
    }

    async function kirimChat(e) {
        e.preventDefault();
        const form = e.target;
        const inp = document.getElementById('input-pesan-chat');
        const btn = document.getElementById('btn-kirim-chat');
        const isi = (inp?.value || '').trim();
        if (!isi) return;
        if (btn) btn.disabled = true;
        try {
            const res = await fetch('{{ route('chat.kirim', $lawan, false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ isi })
            });
            if (res.ok) {
                inp.value = '';
                await muatPesan();
                if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
            } else {
                form.submit();
            }
        } catch (err) {
            form.submit();
        } finally {
            if (btn) btn.disabled = false;
            inp?.focus();
        }
    }

    setInterval(muatPesan, 4000);
    @endif
</script>
@endsection
