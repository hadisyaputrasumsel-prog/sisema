<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        Setting::applyMailConfig();

        VerifyEmail::toMailUsing(fn ($user, string $url) => (new MailMessage)
            ->subject('Verifikasi email akun '.config('app.name'))
            ->greeting('Halo '.$user->name.',')
            ->line('Klik tombol di bawah untuk memverifikasi email dan mengaktifkan akun pendaftaran seminar Anda.')
            ->action('Verifikasi email', $url)
            ->line('Abaikan email ini jika Anda tidak merasa membuat akun.'));

        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Atur ulang kata sandi '.config('app.name'))
            ->line('Kami menerima permintaan atur ulang kata sandi untuk akun Anda.')
            ->action('Buat kata sandi baru', route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]))
            ->line('Link berlaku 60 menit. Abaikan jika Anda tidak memintanya.'));
    }
}
