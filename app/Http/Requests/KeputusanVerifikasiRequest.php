<?php

namespace App\Http\Requests;

use App\Enums\KodePeran;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi bentuk isian keputusan verifikasi: Teruskan, Kembalikan, Tolak (FR-009 sampai FR-011).
 * Dipakai juga verifikasi pengajuan ahli waris (FR-019), yang tidak memerlukan FV-7.
 * Syarat alur (centang wajib, batas waktu, dokumen wajib) diperiksa di CavetService.
 * Hak akses diperiksa di CavetPolicy::verifikasi.
 */
class KeputusanVerifikasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $aturan = ['ttd_atasan' => ['nullable', 'boolean']];

        if ($this->routeIs('verifikasi.kembalikan', 'verifikasi.tolak', 'ahli-waris.verifikasi.kembalikan', 'ahli-waris.verifikasi.tolak')) {
            $aturan['catatan'] = ['required', 'string', 'max:2000'];
        }

        // TP-I wajib mengunggah FV-7 saat meneruskan ke Pusat. TODO validasi: Q-14
        if ($this->routeIs('verifikasi.teruskan') && $this->user()->punyaPeran(KodePeran::TP1)) {
            $aturan['berkas_fv7'] = [
                'required',
                'file',
                'mimes:'.implode(',', config('sisdavet.dokumen_tipe')),
                'max:'.config('sisdavet.dokumen_maks_kb'),
            ];
        }

        return $aturan;
    }

    public function messages(): array
    {
        $maksMb = config('sisdavet.dokumen_maks_kb') / 1024;

        return [
            'catatan.required' => 'Catatan wajib diisi.',
            'catatan.max' => 'Catatan paling banyak 2000 karakter.',
            'berkas_fv7.required' => 'Unggah berita acara litring (FV-7) sebelum meneruskan ke Pusat.',
            'berkas_fv7.file' => 'Berkas FV-7 gagal diterima. Coba unggah lagi.',
            'berkas_fv7.uploaded' => 'Berkas FV-7 gagal diterima. Pastikan ukurannya tidak lebih dari '.$maksMb.' MB.',
            'berkas_fv7.mimes' => 'Berkas FV-7 harus berupa PDF, JPG, atau PNG.',
            'berkas_fv7.max' => 'Ukuran berkas FV-7 paling besar '.$maksMb.' MB.',
        ];
    }

    public function ttdAtasan(): bool
    {
        return $this->boolean('ttd_atasan');
    }
}
