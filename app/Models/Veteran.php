<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Veteran extends Model
{
    protected $table = 'veteran';

    /** Cakupan mengikuti satuan pendaftar cavet asal (BR-08). Null berarti semua. */
    public function scopeDalamCakupan(Builder $query, Pengguna $pengguna): Builder
    {
        $idSatuan = $pengguna->satuanTerjangkauIds();

        if ($idSatuan === null) {
            return $query;
        }

        return $query->whereHas('cavet', fn (Builder $cavet) => $cavet->whereIn('satuan_id', $idSatuan));
    }

    protected $fillable = ['cavet_id', 'golongan_id', 'npv', 'hidup', 'tanggal_meninggal', 'nomor_kep', 'tanggal_kep', 'nomor_urut_kep'];

    protected function casts(): array
    {
        return [
            'hidup' => 'boolean',
            'tanggal_meninggal' => 'date',
            'tanggal_kep' => 'date',
        ];
    }

    /**
     * NPV untuk tampilan, format XX.XXX.XXX. Contoh 21211341 menjadi 21.211.341.
     * Kolom npv sendiri disimpan tanpa titik.
     */
    // TODO validasi: Q-17
    protected function npvTampil(): Attribute
    {
        return Attribute::get(function () {
            $npv = (string) $this->npv;

            if (! preg_match('/^\d{8}$/', $npv)) {
                return $npv;
            }

            return substr($npv, 0, 2).'.'.substr($npv, 2, 3).'.'.substr($npv, 5, 3);
        });
    }

    /** KEP Menhan belum dicatat (FR-026). */
    public function menungguKep(): bool
    {
        return $this->tanggal_kep === null;
    }

    public function cavet(): BelongsTo
    {
        return $this->belongsTo(Cavet::class, 'cavet_id');
    }

    public function golongan(): BelongsTo
    {
        return $this->belongsTo(Golongan::class, 'golongan_id');
    }

    public function pengajuanAhliWaris(): HasMany
    {
        return $this->hasMany(PengajuanAhliWaris::class, 'veteran_id');
    }
}
