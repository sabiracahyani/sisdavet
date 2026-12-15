<?php

namespace App\Support;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Penyedia pengguna untuk guard web. Sama dengan bawaan Eloquent, kecuali masuk lewat cookie
 * "Ingat saya" ditolak bila akun sudah dinonaktifkan, agar cookie lama tidak membuka akses
 * yang sudah dicabut Admin Pusat. Masuk dengan kata sandi diperiksa di MasukRequest.
 */
class PenggunaAktifProvider extends EloquentUserProvider
{
    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        $pengguna = parent::retrieveByToken($identifier, $token);

        return $pengguna?->aktif ? $pengguna : null;
    }
}
