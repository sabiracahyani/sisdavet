<?php

namespace App\Http\Requests;

use App\Enums\PeruntukanDokumen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi unggah dokumen pengajuan ahli waris oleh TP-II (FR-018, NFR-S5).
 * Hak akses diperiksa di PengajuanAhliWarisPolicy::update.
 */
class UnggahDokumenPengajuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis_dokumen_id' => [
                'required',
                'integer',
                Rule::exists('jenis_dokumen', 'id')->where('peruntukan', PeruntukanDokumen::AHLI_WARIS->value),
            ],
            'berkas' => [
                'required',
                'file',
                'mimes:'.implode(',', config('sisdavet.dokumen_tipe')),
                'max:'.config('sisdavet.dokumen_maks_kb'),
            ],
        ];
    }

    public function messages(): array
    {
        $maksMb = config('sisdavet.dokumen_maks_kb') / 1024;

        return [
            'jenis_dokumen_id.required' => 'Pilih jenis dokumen.',
            'jenis_dokumen_id.integer' => 'Jenis dokumen yang dipilih tidak tersedia.',
            'jenis_dokumen_id.exists' => 'Jenis dokumen yang dipilih tidak tersedia.',
            'berkas.required' => 'Pilih berkas yang akan diunggah.',
            'berkas.file' => 'Berkas gagal diterima. Coba unggah lagi.',
            'berkas.uploaded' => 'Berkas gagal diterima. Pastikan ukurannya tidak lebih dari '.$maksMb.' MB.',
            'berkas.mimes' => 'Berkas harus berupa PDF, JPG, atau PNG.',
            'berkas.max' => 'Ukuran berkas paling besar '.$maksMb.' MB.',
        ];
    }
}
