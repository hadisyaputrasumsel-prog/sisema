<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen (Pembimbing / Penguji)',
        'admin' => 'Admin (Verifikator)',
        'superadmin' => 'Superadmin',
        'kaprodi' => 'Ketua Program Studi',
    ];

    protected $fillable = [
        'name', 'email', 'password', 'role', 'nim', 'no_hp', 'prodi_id', 'dosen_id', 'nidn', 'ttd_path', 'foto_path',
        'last_seen_at', 'last_ip', 'last_user_agent', 'last_lat', 'last_lng', 'last_location_label',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_seen_at' => 'datetime',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function effectiveDosenId(): ?int
    {
        if ($this->dosen_id) {
            return $this->dosen_id;
        }

        if ($this->role === 'kaprodi') {
            return Dosen::query()
                ->when($this->nidn, fn ($q) => $q->where('nidn', $this->nidn))
                ->orWhere('nama', $this->name)
                ->value('id');
        }

        return null;
    }

    public function pendaftaran(): HasOne
    {
        return $this->hasOne(Pendaftaran::class)->latestOfMany();
    }

    public function pendaftarans(): HasMany
    {
        return $this->hasMany(Pendaftaran::class)->latest();
    }

    public function suratPengantars(): HasMany
    {
        return $this->hasMany(SuratPengantar::class)->latest();
    }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            'superadmin' => 'admin.mahasiswa',
            'admin' => 'admin.index',
            'kaprodi' => 'kaprodi.index',
            'dosen' => 'dosen.index',
            default => 'mahasiswa.index',
        };
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_path
            ? route('akun.foto', [$this, 'v' => $this->updated_at?->timestamp ?? 1], false)
            : null;
    }

    public function inisial(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $letters = collect($parts)->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

        return $letters !== '' ? $letters : 'U';
    }
}
