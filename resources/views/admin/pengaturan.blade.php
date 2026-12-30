@extends('layouts.app')
@section('title', 'Pengaturan email')
@section('content')
<div class="card">
    <h1>Pengaturan Email &amp; SMTP</h1>
    <p class="muted">Atur pengiriman email verifikasi akun mahasiswa dan notifikasi jadwal ujian langsung dari sini. Password SMTP disimpan terenkripsi.</p>

    <form method="POST" action="{{ route('admin.pengaturan.simpan') }}">
        @csrf
        <div class="grid2">
            <div>
                <label for="mail_mailer">Mode pengiriman</label>
                <select id="mail_mailer" name="mail_mailer">
                    <option value="log" @selected(old('mail_mailer', $mail['mail_mailer']) === 'log')>Log lokal (uji coba, ditulis ke laravel.log)</option>
                    <option value="smtp" @selected(old('mail_mailer', $mail['mail_mailer']) === 'smtp')>SMTP (kirim email sungguhan)</option>
                </select>
            </div>
            <div>
                <label for="mail_scheme">Enkripsi / Skema</label>
                <select id="mail_scheme" name="mail_scheme">
                    <option value="" @selected(old('mail_scheme', $mail['mail_scheme']) === null || old('mail_scheme', $mail['mail_scheme']) === '')>Otomatis (STARTTLS / port 587)</option>
                    <option value="smtp" @selected(old('mail_scheme', $mail['mail_scheme']) === 'smtp')>smtp (STARTTLS)</option>
                    <option value="smtps" @selected(old('mail_scheme', $mail['mail_scheme']) === 'smtps')>smtps (SSL / port 465)</option>
                </select>
            </div>
            <div>
                <label for="mail_host">SMTP Host</label>
                <input id="mail_host" name="mail_host" value="{{ old('mail_host', $mail['mail_host']) }}" placeholder="mis. smtp.gmail.com">
            </div>
            <div>
                <label for="mail_port">SMTP Port</label>
                <input id="mail_port" name="mail_port" type="number" value="{{ old('mail_port', $mail['mail_port']) }}" placeholder="587">
            </div>
            <div>
                <label for="mail_username">Username / Email SMTP</label>
                <input id="mail_username" name="mail_username" value="{{ old('mail_username', $mail['mail_username']) }}" placeholder="mis. akun@gmail.com">
            </div>
            <div>
                <label for="mail_password">Password / App Password SMTP</label>
                <input id="mail_password" name="mail_password" type="password" placeholder="{{ $mail['has_password'] ? 'Sudah tersimpan (kosongkan jika tidak diubah)' : 'Masukkan App Password' }}">
            </div>
            <div>
                <label for="mail_from_address">Email pengirim</label>
                <input id="mail_from_address" name="mail_from_address" type="email" value="{{ old('mail_from_address', $mail['mail_from_address']) }}" required>
            </div>
            <div>
                <label for="mail_from_name">Nama pengirim</label>
                <input id="mail_from_name" name="mail_from_name" value="{{ old('mail_from_name', $mail['mail_from_name']) }}" required>
            </div>
        </div>
        <div style="margin-top:16px">
            <button>Simpan pengaturan email</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>Uji Kirim Email</h2>
    <p class="muted">Pastikan pengaturan di atas sudah disimpan, lalu kirim email percobaan untuk memastikan SMTP berfungsi.</p>
    <form method="POST" action="{{ route('admin.pengaturan.tes') }}" class="baris">
        @csrf
        <input name="tujuan" type="email" value="{{ old('tujuan', auth()->user()->email) }}" placeholder="Email tujuan tes" style="max-width:320px" required>
        <button class="sek">Kirim email tes</button>
    </form>
</div>

<div class="card">
    <details>
        <summary style="list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:12px">
            <div>
                <h2 style="margin:0">Panduan Pengisian SMTP</h2>
                <div class="muted" style="font-size:13px;margin-top:2px">Klik untuk melihat host, port, dan langkah membuat App Password Gmail / Google Workspace.</div>
            </div>
            <span class="btn sek kecil">Lihat Panduan</span>
        </summary>
        <div style="margin-top:14px">
        <table>
        <tr>
            <th>Layanan Email</th>
            <th>SMTP Host</th>
            <th>Port &amp; Skema</th>
            <th>Keterangan Username &amp; Password</th>
        </tr>
        <tr>
            <td><b>Gmail / Google Workspace</b><br><span class="muted">termasuk @uss.ac.id via Google</span></td>
            <td><code>smtp.gmail.com</code></td>
            <td><code>587</code> (Otomatis / <code>smtp</code>)<br>atau <code>465</code> (<code>smtps</code>)</td>
            <td>Isi Username dengan email lengkap. Password wajib memakai <b>App Password 16 digit</b> (aktifkan Verifikasi 2 Langkah di akun Google &rarr; Keamanan &rarr; Sandi aplikasi), bukan password login biasa.</td>
        </tr>
        <tr>
            <td><b>Email Hosting / cPanel</b><br><span class="muted">server domain kampus</span></td>
            <td><code>mail.uss.ac.id</code><br><span class="muted">atau sesuai host cPanel</span></td>
            <td><code>465</code> (<code>smtps</code>)<br>atau <code>587</code> (<code>smtp</code>)</td>
            <td>Gunakan email &amp; password akun email yang dibuat pada menu Email Accounts di cPanel.</td>
        </tr>
        <tr>
            <td><b>Microsoft 365 / Outlook</b></td>
            <td><code>smtp.office365.com</code></td>
            <td><code>587</code> (<code>smtp</code>)</td>
            <td>Gunakan email &amp; password akun Microsoft 365 (atau App Password jika MFA aktif).</td>
        </tr>
    </table>
    <div style="margin-top:14px;padding:12px 14px;background:#f8fafc;border:1px solid var(--garis);border-radius:9px">
        <b>Langkah membuat App Password 16 digit di Google / Gmail:</b>
        <ol style="margin:6px 0 0 18px;padding:0;font-size:13.5px;line-height:1.6">
            <li>Buka <code>myaccount.google.com</code> &rarr; menu <b>Keamanan</b> &rarr; aktifkan <b>Verifikasi 2 Langkah</b> sampai berstatus aktif.</li>
            <li>Setelah aktif, buka langsung <code>myaccount.google.com/apppasswords</code> (atau cari <b>Sandi aplikasi</b> di kolom pencarian Akun Google).</li>
            <li>Isi nama aplikasi (mis. <code>SISEMA USS</code>) lalu klik <b>Buat</b>.</li>
            <li>Salin 16 karakter sandi aplikasi (tanpa spasi) ke kolom <b>Password / App Password SMTP</b> di atas, lalu klik <b>Simpan pengaturan email</b>.</li>
            <li>Jika memakai akun Google Workspace kampus dan menu Sandi aplikasi tidak muncul, gunakan akun Gmail biasa atau minta Admin Google Workspace mengaktifkan App Passwords.</li>
        </ol>
    </div>
    <div class="alert info" style="margin-top:14px;margin-bottom:0">
        <b>Catatan setelah deploy:</b> pastikan <code>APP_URL</code> di file <code>.env</code> server diisi sesuai domain asli aplikasi (mis. <code>https://seminar.uss.ac.id</code>) agar link verifikasi di dalam email mengarah ke alamat yang benar.
    </div>
        </div>
    </details>
</div>

<div class="card" style="border-left:4px solid #16a34a">
    <h2 style="margin:0 0 6px">Pengaturan WhatsApp Gateway (Self-Hosted WAHA / Baileys)</h2>
    <p class="muted" style="margin:0 0 14px">Kirim notifikasi verifikasi berkas, jadwal ujian, surat pengantar, dan pengingat H-1 langsung ke nomor WhatsApp mahasiswa &amp; dosen.</p>

    <form method="POST" action="{{ route('admin.pengaturan.wa.simpan') }}">
        @csrf
        <div class="grid2">
            <div>
                <label for="wa_mode">Mode WhatsApp Gateway</label>
                <select id="wa_mode" name="wa_mode">
                    <option value="off" @selected(old('wa_mode', $wa['wa_mode']) === 'off')>Nonaktif (hanya Email &amp; Aplikasi)</option>
                    <option value="log" @selected(old('wa_mode', $wa['wa_mode']) === 'log')>Log lokal (uji coba, ditulis ke laravel.log)</option>
                    <option value="waha" @selected(old('wa_mode', $wa['wa_mode']) === 'waha')>WAHA Self-Hosted (POST /api/sendText)</option>
                    <option value="http" @selected(old('wa_mode', $wa['wa_mode']) === 'http')>Baileys / Custom HTTP REST API</option>
                </select>
            </div>
            <div>
                <label for="wa_url">URL Server / Endpoint API</label>
                <input id="wa_url" name="wa_url" value="{{ old('wa_url', $wa['wa_url']) }}" placeholder="mis. http://waha:3000">
            </div>
            <div>
                <label for="wa_session">Nama Session (untuk WAHA)</label>
                <input id="wa_session" name="wa_session" value="{{ old('wa_session', $wa['wa_session']) }}" placeholder="default">
            </div>
            <div>
                <label for="wa_token">API Key / Bearer Token (opsional)</label>
                <input id="wa_token" name="wa_token" type="password" placeholder="{{ $wa['has_token'] ? 'Sudah tersimpan (kosongkan jika tidak diubah)' : 'Masukkan API Key jika diaktifkan' }}">
            </div>
        </div>
        <div style="margin-top:14px">
            <button>Simpan pengaturan WA</button>
        </div>
    </form>

    <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--garis)">
        <b>Uji Kirim WhatsApp</b>
        <form method="POST" action="{{ route('admin.pengaturan.wa.tes') }}" class="baris" style="margin-top:8px">
            @csrf
            <input name="tujuan_wa" value="{{ old('tujuan_wa', auth()->user()->no_hp) }}" placeholder="Nomor WA tujuan (mis. 08123456789)" style="max-width:320px" required>
            <button class="sek">Kirim WA tes</button>
        </form>
    </div>

    <details style="margin-top:14px">
        <summary style="cursor:pointer;font-weight:600;color:var(--biru);font-size:13.5px">Panduan Menjalankan WAHA / Baileys di Server</summary>
        <div style="margin-top:8px;padding:12px 14px;background:#f8fafc;border:1px solid var(--garis);border-radius:9px;font-size:13.5px;line-height:1.6">
            <b>Opsi A — WAHA (Sudah termasuk di <code>docker-compose.yml</code>):</b><br>
            Setelah redeploy stack di Portainer, buka <code>http://202.146.181.85:3000/dashboard</code> (login default: <code>admin</code> / <code>waha_secret</code>), start session <code>default</code>, lalu scan QR dengan WhatsApp resmi prodi/fakultas. Pada pengaturan di atas, pilih mode <b>WAHA Self-Hosted</b> dan isi URL dengan <code>http://waha:3000</code>.<br><br>
            <b>Opsi B — Baileys REST API (Node.js):</b><br>
            Jalankan service Baileys (mis. port <code>3001</code>) yang menerima <code>POST</code> JSON (<code>number</code>/<code>to</code> dan <code>message</code>/<code>text</code>), lalu pilih mode <b>Baileys / Custom HTTP REST API</b> dan isi URL endpoint lengkapnya (mis. <code>http://127.0.0.1:3001/send-message</code>).
        </div>
    </details>
</div>
@endsection
