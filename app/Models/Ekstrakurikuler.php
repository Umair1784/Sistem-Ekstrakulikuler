<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ekstrakurikuler extends Model
{
    protected $table = 'ekstrakurikuler';

    protected $primaryKey = 'id_ekskul';

    protected $keyType = 'int';

    public $incrementing = true;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_pembina',
        'nama_ekskul',
        'deskripsi',
        'visi',
        'misi',
    ];

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(Pembina::class, 'id_pembina', 'id_pembina');
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'id_ekskul', 'id_ekskul');
    }

    public function pengumuman(): HasMany
    {
        return $this->hasMany(Pengumuman::class, 'id_ekskul', 'id_ekskul');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'id_ekskul', 'id_ekskul');
    }

    public function lomba(): HasMany
    {
        return $this->hasMany(Lomba::class, 'id_ekskul', 'id_ekskul');
    }
}
