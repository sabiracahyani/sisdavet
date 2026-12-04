<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\StatusPendaftar;
use App\Models\Concerns\DibatasiSatuan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cavet extends Model
{
    // Soft delete hanya di tabel ini (cavet DRAFT).
    use SoftDeletes;

    // Cakupan data menurut satuan pendaftar.
    use DibatasiSatuan;

    protected $table = 'cavet';

    protected $fillable = [
        'satuan_id', 'kategori_id', 'provinsi_id', 'usul_golongan_id', 'status_cavet_id',
        'nik', 'nama', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat',
        'nrp_nip', 'pekerjaan', 'status_pendaftar', 'predikat', 'riwayat_perjuangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'jenis_kelamin' => JenisKelamin::class,
            'status_pendaftar' => StatusPendaftar::class,
        ];
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    // Provinsi domisili.
    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'provinsi_id');
    }

    public function usulGolongan(): BelongsTo
    {
        return $this->belongsTo(Golongan::class, 'usul_golongan_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusCavet::class, 'status_cavet_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenCavet::class, 'cavet_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusCavet::class, 'cavet_id');
    }

    /**
     * Baris riwayat terbaru. Untuk cavet DIKEMBALIKAN atau DITOLAK, baris ini memuat
     * catatan dan batas perbaikan karena statusnya belum berubah sejak itu.
     */
    public function riwayatTerakhir(): HasOne
    {
        return $this->hasOne(RiwayatStatusCavet::class, 'cavet_id')->latestOfMany();
    }

    public function verifikasi(): HasMany
    {
        return $this->hasMany(VerifikasiCavet::class, 'cavet_id');
    }

    public function penetapan(): HasOne
    {
        return $this->hasOne(PenetapanCavet::class, 'cavet_id');
    }

    public function veteran(): HasOne
    {
        return $this->hasOne(Veteran::class, 'cavet_id');
    }
}
