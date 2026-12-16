<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\StatusPendaftar;
use App\Models\Concerns\DibatasiSatuan;
use App\Support\NikTanggalLahir;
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
        'satuan_id', 'kategori_id', 'provinsi_id', 'golongan_id', 'status_cavet_id',
        'nomor_pendaftaran', 'nomor_urut_pendaftaran', 'tanggal_pendaftaran',
        'nik', 'nama', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat',
        'nrp_nip', 'pekerjaan', 'status_pendaftar', 'masa_bakti_tahun', 'masa_bakti_bulan',
        'tanggal_meninggal', 'riwayat_perjuangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_pendaftaran' => 'date',
            'tanggal_meninggal' => 'date',
            'masa_bakti_tahun' => 'integer',
            'masa_bakti_bulan' => 'integer',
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

    /**
     * Golongan hasil hitungan predikat dan masa bakti (FR-024).
     * Predikat (jenis veteran) diturunkan dari golongan ini, tidak disimpan sebagai kolom.
     */
    public function golongan(): BelongsTo
    {
        return $this->belongsTo(Golongan::class, 'golongan_id');
    }

    // Ahli waris Cavet Anumerta (FR-025).
    public function ahliWaris(): HasMany
    {
        return $this->hasMany(AhliWarisCavet::class, 'cavet_id');
    }

    /** Predikat Anumerta. Relasi golongan.jenisVeteran dimuat bila belum. */
    public function anumerta(): bool
    {
        return (bool) $this->golongan?->jenisVeteran?->anumerta();
    }

    /** Masa bakti untuk tampilan, misalnya "1 tahun 0 bulan". Null bila belum diisi. */
    public function masaBaktiTampil(): ?string
    {
        if ($this->masa_bakti_tahun === null && $this->masa_bakti_bulan === null) {
            // Anumerta tidak membutuhkan masa bakti (FR-003), jadi tidak ditampilkan sebagai "belum diisi".
            return $this->anumerta() ? 'Tidak diperlukan (Anumerta)' : null;
        }

        return ((int) $this->masa_bakti_tahun).' tahun '.((int) $this->masa_bakti_bulan).' bulan';
    }

    /** Peringatan NIK tidak cocok dengan tanggal lahir (FR-027). */
    public function nikCocok(): bool
    {
        return NikTanggalLahir::cocok($this->nik, $this->tanggal_lahir, $this->jenis_kelamin);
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
     * Baris riwayat terbaru. Untuk cavet DITOLAK, baris ini memuat catatan penolakan
     * karena statusnya belum berubah sejak itu.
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
