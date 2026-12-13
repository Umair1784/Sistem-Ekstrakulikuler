<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    protected $table = 'siswa';

    protected $primaryKey = 'id_siswa';

    protected $keyType = 'int';

    public $incrementing = true;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'id_orangtua',
        'nisn',
        'nama',
        'kelas',
        'jenis_kelamin',
        'alamat',
        'nomor_hp',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nisn' => 'string',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function orangTua(): BelongsTo
    {
        return $this->belongsTo(OrangTua::class, 'id_orangtua', 'id_orangtua');
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'id_siswa', 'id_siswa');
    }

    public function prestasi(): HasMany
    {
        return $this->hasMany(Prestasi::class, 'id_siswa', 'id_siswa');
    }
}
