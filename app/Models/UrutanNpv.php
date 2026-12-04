<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UrutanNpv extends Model
{
    protected $table = 'urutan_npv';

    protected $fillable = ['awalan', 'nomor_terakhir'];

    protected function casts(): array
    {
        return ['nomor_terakhir' => 'integer'];
    }
}
