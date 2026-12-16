<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisVeteran extends Model
{
    protected $table = 'jenis_veteran';

    protected $fillable = ['kode', 'nama'];

    /** Awalan kode lima predikat Anumerta (BR-27). */
    public const AWALAN_ANUMERTA = 'ANUMERTA_';

    public static function kodeAnumerta(string $kode): bool
    {
        return str_starts_with($kode, self::AWALAN_ANUMERTA);
    }

    public function anumerta(): bool
    {
        return self::kodeAnumerta($this->kode);
    }

    /** Perdamaian dan Anumerta Perdamaian (BR-32). */
    public function perdamaian(): bool
    {
        return in_array($this->kode, ['PERDAMAIAN', self::AWALAN_ANUMERTA.'PERDAMAIAN'], true);
    }

    public function golongan(): HasMany
    {
        return $this->hasMany(Golongan::class, 'jenis_veteran_id');
    }
}
