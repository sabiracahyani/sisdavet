<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubunganKeluarga extends Model
{
    protected $table = 'hubungan_keluarga';

    protected $fillable = ['nama'];

    // Tidak berlaku untuk ahli waris Anumerta PKRI (Pasal 8 Permenhan 10/2016, BR-30).
    public const NAMA_ORANG_TUA = 'Orang tua kandung';
}
