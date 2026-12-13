<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lomba extends Model
{
    protected $table = 'lomba';

    protected $primaryKey = 'id_lomba';

    protected $keyType = 'int';

    public $incrementing = true;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_ekskul',
        'nama_lomba',
        'tanggal',
        'tingkat',
        'lokasi',
        'deskripsi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
        ];
    }

    public function ekstrakurikuler(): BelongsTo
    {
        return $this->belongsTo(Ekstrakurikuler::class, 'id_ekskul', 'id_ekskul');
    }

    public function prestasi(): HasMany
    {
        return $this->hasMany(Prestasi::class, 'id_lomba', 'id_lomba');
    }
}
