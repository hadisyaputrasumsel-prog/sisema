@php $fotoUrl = $user->fotoUrl(); @endphp
<div class="card" style="max-width:560px">
    <h2 style="margin:0 0 6px">Foto Profil</h2>
    <p class="muted" style="margin:0 0 14px">Format JPG, PNG, atau WEBP (maks. 2 MB). Pilih foto untuk mengatur zoom (+ / -) dan posisi crop sebelum disimpan.</p>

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

    <form id="form-foto-profil" method="POST" action="{{ route('akun.foto.simpan') }}" enctype="multipart/form-data">
        @csrf
        <label for="foto_profil_input" style="margin-top:0">Pilih Foto Profil</label>
        <input id="foto_profil_input" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
        <div class="baris" style="margin-top:12px;gap:8px">
            <button type="submit">{{ $fotoUrl ? 'Ganti Foto Profil' : 'Simpan Foto Profil' }}</button>
            <button type="button" id="btn-buka-crop" class="sek kecil" style="display:none" onclick="bukaModalCropFoto()">Atur Zoom &amp; Crop</button>
        </div>
    </form>

    @if ($fotoUrl)
        <form method="POST" action="{{ route('akun.foto.hapus') }}" onsubmit="return confirm('Hapus foto profil saat ini?')" style="margin-top:10px">
            @csrf @method('DELETE')
            <button class="merah kecil">Hapus Foto Profil</button>
        </form>
    @endif
</div>

<div id="modal-crop-foto" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.72);align-items:center;justify-content:center;padding:16px">
    <div style="background:#fff;border-radius:14px;max-width:380px;width:100%;padding:20px;box-shadow:0 20px 45px rgba(15,23,42,.35);text-align:center">
        <h3 style="margin:0 0 6px;font-size:17px">Atur Zoom &amp; Crop Foto Profil</h3>
        <p class="muted" style="margin:0 0 14px;font-size:13px">Geser foto di dalam lingkaran dan atur zoom + / - sesuai keinginan.</p>

        <div style="position:relative;width:260px;height:260px;margin:0 auto;border-radius:999px;overflow:hidden;border:3px solid var(--biru);background:#f1f5f9;touch-action:none;cursor:grab" id="crop-stage">
            <canvas id="crop-canvas-preview" width="260" height="260" style="display:block;width:260px;height:260px"></canvas>
        </div>

        <div class="baris" style="justify-content:center;align-items:center;gap:10px;margin-top:14px">
            <button type="button" class="sek kecil" onclick="ubahZoomCrop(-0.15)" title="Perkecil" style="min-width:36px;font-weight:800">&minus;</button>
            <input type="range" id="crop-zoom-range" min="1" max="3" step="0.05" value="1" oninput="setZoomCrop(parseFloat(this.value))" style="flex:1;margin:0">
            <button type="button" class="sek kecil" onclick="ubahZoomCrop(0.15)" title="Perbesar" style="min-width:36px;font-weight:800">+</button>
        </div>
        <div class="muted" style="font-size:12px;margin-top:4px">Zoom: <span id="crop-zoom-label">1.00</span>x</div>

        <div class="baris" style="justify-content:center;gap:8px;margin-top:16px">
            <button type="button" class="sek kecil" onclick="resetPosisiCrop()">Reset</button>
            <button type="button" class="sek kecil" onclick="tutupModalCropFoto()">Batal</button>
            <button type="button" id="btn-simpan-crop" onclick="terapkanDanUploadCrop()">Simpan Foto</button>
        </div>
    </div>
</div>

<script>
(function () {
    const VP = 260;
    const OUTPUT = 400;
    const fileInput = document.getElementById('foto_profil_input');
    const modal = document.getElementById('modal-crop-foto');
    const stage = document.getElementById('crop-stage');
    const canvas = document.getElementById('crop-canvas-preview');
    const ctx = canvas ? canvas.getContext('2d') : null;
    const zoomRange = document.getElementById('crop-zoom-range');
    const zoomLabel = document.getElementById('crop-zoom-label');
    const btnBuka = document.getElementById('btn-buka-crop');
    const formFoto = document.getElementById('form-foto-profil');

    let cropImg = null;
    let baseScale = 1;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let dragging = false;
    let startX = 0;
    let startY = 0;
    let sudahDicrop = false;

    function clampOffset() {
        if (!cropImg) return;
        const scale = baseScale * zoom;
        const drawW = cropImg.naturalWidth * scale;
        const drawH = cropImg.naturalHeight * scale;
        const maxX = Math.max(0, (drawW - VP) / 2);
        const maxY = Math.max(0, (drawH - VP) / 2);
        offsetX = Math.max(-maxX, Math.min(maxX, offsetX));
        offsetY = Math.max(-maxY, Math.min(maxY, offsetY));
    }

    function gambarPreview() {
        if (!ctx || !cropImg) return;
        clampOffset();
        const scale = baseScale * zoom;
        const drawW = cropImg.naturalWidth * scale;
        const drawH = cropImg.naturalHeight * scale;
        const x = (VP - drawW) / 2 + offsetX;
        const y = (VP - drawH) / 2 + offsetY;
        ctx.clearRect(0, 0, VP, VP);
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(cropImg, x, y, drawW, drawH);
        if (zoomRange) zoomRange.value = String(zoom);
        if (zoomLabel) zoomLabel.textContent = zoom.toFixed(2);
    }

    window.bukaModalCropFoto = function () {
        if (!modal || !cropImg) return;
        modal.style.display = 'flex';
        gambarPreview();
    };

    window.tutupModalCropFoto = function () {
        if (modal) modal.style.display = 'none';
    };

    window.setZoomCrop = function (val) {
        zoom = Math.max(1, Math.min(3, val || 1));
        gambarPreview();
    };

    window.ubahZoomCrop = function (delta) {
        window.setZoomCrop(zoom + delta);
    };

    window.resetPosisiCrop = function () {
        zoom = 1;
        offsetX = 0;
        offsetY = 0;
        gambarPreview();
    };

    window.terapkanDanUploadCrop = function () {
        if (!cropImg || !formFoto) return;
        const btn = document.getElementById('btn-simpan-crop');
        if (btn) btn.disabled = true;

        const out = document.createElement('canvas');
        out.width = OUTPUT;
        out.height = OUTPUT;
        const octx = out.getContext('2d');
        const ratio = OUTPUT / VP;
        const scale = baseScale * zoom * ratio;
        const drawW = cropImg.naturalWidth * scale;
        const drawH = cropImg.naturalHeight * scale;
        const x = (OUTPUT - drawW) / 2 + offsetX * ratio;
        const y = (OUTPUT - drawH) / 2 + offsetY * ratio;

        octx.fillStyle = '#ffffff';
        octx.fillRect(0, 0, OUTPUT, OUTPUT);
        octx.imageSmoothingEnabled = true;
        octx.imageSmoothingQuality = 'high';
        octx.drawImage(cropImg, x, y, drawW, drawH);

        out.toBlob(async function (blob) {
            if (!blob) {
                if (btn) btn.disabled = false;
                return;
            }
            const croppedFile = new File([blob], 'foto-profil.jpg', { type: 'image/jpeg' });
            try {
                if (typeof DataTransfer !== 'undefined' && fileInput) {
                    const dt = new DataTransfer();
                    dt.items.add(croppedFile);
                    fileInput.files = dt.files;
                    sudahDicrop = true;
                    tutupModalCropFoto();
                    formFoto.submit();
                    return;
                }
            } catch (e) {}

            // Fallback upload via FormData jika DataTransfer tidak didukung
            const fd = new FormData(formFoto);
            fd.set('foto', croppedFile);
            const res = await fetch(formFoto.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: fd
            });
            if (res.ok) {
                window.location.reload();
            } else {
                if (btn) btn.disabled = false;
                alert('Gagal mengunggah foto profil.');
            }
        }, 'image/jpeg', 0.92);
    };

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (sudahDicrop) {
                sudahDicrop = false;
                return;
            }
            const file = fileInput.files && fileInput.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = function () {
                    cropImg = img;
                    baseScale = Math.max(VP / img.naturalWidth, VP / img.naturalHeight);
                    zoom = 1;
                    offsetX = 0;
                    offsetY = 0;
                    if (btnBuka) btnBuka.style.display = 'inline-flex';
                    bukaModalCropFoto();
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    if (stage) {
        const startDrag = (clientX, clientY) => {
            dragging = true;
            startX = clientX;
            startY = clientY;
            stage.style.cursor = 'grabbing';
        };
        const moveDrag = (clientX, clientY) => {
            if (!dragging) return;
            offsetX += clientX - startX;
            offsetY += clientY - startY;
            startX = clientX;
            startY = clientY;
            gambarPreview();
        };
        const endDrag = () => {
            dragging = false;
            stage.style.cursor = 'grab';
        };

        stage.addEventListener('mousedown', e => startDrag(e.clientX, e.clientY));
        window.addEventListener('mousemove', e => moveDrag(e.clientX, e.clientY));
        window.addEventListener('mouseup', endDrag);

        stage.addEventListener('touchstart', e => {
            if (e.touches.length === 1) startDrag(e.touches[0].clientX, e.touches[0].clientY);
        }, { passive: true });
        window.addEventListener('touchmove', e => {
            if (dragging && e.touches.length === 1) moveDrag(e.touches[0].clientX, e.touches[0].clientY);
        }, { passive: true });
        window.addEventListener('touchend', endDrag);
    }
})();
</script>
