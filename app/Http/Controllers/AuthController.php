<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->homeRoute()));
    }

    public function showRegister()
    {
        return view('auth.register', ['prodis' => Prodi::orderBy('nama')->get()]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30', 'unique:users,nim'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'prodi_id' => ['required', 'exists:prodis,id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [], [
            'name' => 'nama', 'nim' => 'NIM', 'no_hp' => 'nomor WhatsApp', 'prodi_id' => 'program studi', 'password' => 'kata sandi',
        ]);

        $user = User::create($data + ['role' => 'mahasiswa']);

        event(new Registered($user)); // mengirim email verifikasi
        Auth::login($user);

        return redirect()->route('verification.notice');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // ---------- Verifikasi email ----------
    public function verifyNotice(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route($request->user()->homeRoute())
            : view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route($request->user()->homeRoute())->with('ok', 'Email berhasil diverifikasi.');
    }

    public function resendVerification(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('ok', 'Link verifikasi baru sudah dikirim ke email Anda.');
    }

    // ---------- Lupa kata sandi ----------
    public function showForgot()
    {
        return view('auth.forgot-password');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));

        // Pesan sama untuk email terdaftar/tidak, agar daftar email tidak bocor.
        return back()->with('ok', 'Jika email terdaftar, link atur ulang kata sandi sudah dikirim.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', 'Kata sandi berhasil diubah. Silakan masuk.')
            : back()->withErrors(['email' => 'Link atur ulang tidak valid atau sudah kedaluwarsa.']);
    }

    public function showPassword(Request $request)
    {
        return view('auth.ubah-password', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ], [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with('ok', 'Kata sandi akun berhasil diperbarui.');
    }

    public function foto(User $user)
    {
        abort_unless($user->foto_path && Storage::disk('local')->exists($user->foto_path), 404);

        return Storage::disk('local')->response($user->foto_path);
    }

    public function simpanFoto(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.required' => 'Pilih file foto profil terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($user->foto_path) {
            Storage::disk('local')->delete($user->foto_path);
        }

        $path = $request->file('foto')->store("foto_profil/{$user->id}", 'local');
        $user->update(['foto_path' => $path]);

        return back()->with('ok', 'Foto profil berhasil diperbarui.');
    }

    public function hapusFoto(Request $request)
    {
        $user = $request->user();
        if ($user->foto_path) {
            Storage::disk('local')->delete($user->foto_path);
            $user->update(['foto_path' => null]);
        }

        return back()->with('ok', 'Foto profil berhasil dihapus.');
    }

    public function simpanLokasi(Request $request)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $request->user()->update([
            'last_lat' => $data['lat'],
            'last_lng' => $data['lng'],
            'last_location_label' => 'GPS Perangkat',
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function kembaliSuperadmin(Request $request)
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        $back = $request->session()->pull('impersonator_back', route('admin.mahasiswa'));

        abort_unless($impersonatorId, 403, 'Sesi Superadmin asal tidak ditemukan.');

        $superadmin = User::where('role', 'superadmin')->findOrFail($impersonatorId);
        Auth::login($superadmin);
        $request->session()->regenerate();

        return redirect($back)->with('ok', 'Kembali ke akun Superadmin.');
    }
}
