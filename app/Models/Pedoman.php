<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pedoman extends Model
{
    protected $table = 'pedomans';

    protected $fillable = ['prodi_id', 'user_id', 'judul', 'keterangan', 'file_path', 'nama_file'];

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
