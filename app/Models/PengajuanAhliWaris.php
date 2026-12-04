<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanAhliWaris extends Model
{
    protected $table = 'pengajuan_ahli_waris';

    /** Cakupan mengikuti satuan pendaftar cavet asal veteran (BR-08). Null berarti semua. */
    public function scopeDalamCakupan(Builder $query, Pengguna $pengguna): Builder
    {
        $idSatuan = $pengguna->satuanTerjangkauIds();

        if ($idSatuan === null) {
            return $query;
        }

        return $query->whereHas('veteran.cavet', fn (Builder $cavet) => $cavet->whereIn('satuan_id', $idSatuan));
    }

    protected $fillable = ['veteran_id', 'status_pengajuan_id', 'tanggal_meninggal', 'catatan'];

    protected function casts(): array
    {
        return ['tanggal_meninggal' => 'date'];
    }

    /**
     * Satuan yang mendaftarkan cavet asal veteran. Dipakai untuk cakupan akses (BR-08):
     * pengajuan ditangani satuan yang sama dengan pendaftar veterannya.
     */
    public function satuanPendaftarId(): int
    {
        $this->loadMissing('veteran.cavet:id,satuan_id');

        return $this->veteran->cavet->satuan_id;
    }

    public function veteran(): BelongsTo
    {
        return $this->belongsTo(Veteran::class, 'veteran_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusPengajuan::class, 'status_pengajuan_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPengajuanAhliWaris::class, 'pengajuan_ahli_waris_id');
    }

    public function ahliWaris(): BelongsToMany
    {
        return $this->belongsToMany(AhliWaris::class, 'detail_pengajuan_ahli_waris', 'pengajuan_ahli_waris_id', 'ahli_waris_id')
            ->withPivot('hubungan_keluarga_id')
            ->withTimestamps();
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPengajuan::class, 'pengajuan_ahli_waris_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusPengajuan::class, 'pengajuan_ahli_waris_id');
    }

    public function riwayatTerakhir(): HasOne
    {
        return $this->hasOne(RiwayatStatusPengajuan::class, 'pengajuan_ahli_waris_id')->latestOfMany();
    }

    public function verifikasi(): HasMany
    {
        return $this->hasMany(VerifikasiPengajuan::class, 'pengajuan_ahli_waris_id');
    }
}
