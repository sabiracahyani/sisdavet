<?php

namespace App\Models;

use App\Enums\KodePeran;
use App\Enums\TingkatSatuan;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

// Model autentikasi. Login memakai username (bukan email).
class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';

    protected $fillable = ['peran_id', 'satuan_id', 'nama', 'username', 'password', 'aktif'];

    protected $hidden = ['password', 'remember_token'];

    // Peran dan satuan dibaca di setiap halaman (header, menu, cakupan data).
    protected $with = ['peran', 'satuan'];

    /** Hasil hitung cakupan disimpan selama satu permintaan agar tidak query berulang. */
    private ?array $satuanTerjangkau = null;

    private bool $satuanTerjangkauDihitung = false;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(Peran::class, 'peran_id');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function kodePeran(): KodePeran
    {
        return $this->peran->kode;
    }

    public function punyaPeran(KodePeran ...$daftar): bool
    {
        return in_array($this->kodePeran(), $daftar, true);
    }

    /**
     * Id satuan yang datanya boleh dilihat pengguna ini (BR-08).
     * Null berarti semua satuan (Admin Pusat).
     * TP-I hanya TP-II yang berinduk langsung kepadanya (A-12, Q-20).
     */
    // TODO validasi: Q-20 (jumlah tingkat satuan)
    public function satuanTerjangkauIds(): ?array
    {
        if ($this->satuanTerjangkauDihitung) {
            return $this->satuanTerjangkau;
        }

        $this->satuanTerjangkau = match ($this->kodePeran()) {
            KodePeran::PUSAT => null,
            KodePeran::TP1 => Satuan::where('induk_id', $this->satuan_id)
                ->where('tingkat', TingkatSatuan::TP2)
                ->pluck('id')
                ->all(),
            KodePeran::TP2 => [$this->satuan_id],
        };
        $this->satuanTerjangkauDihitung = true;

        return $this->satuanTerjangkau;
    }
}
