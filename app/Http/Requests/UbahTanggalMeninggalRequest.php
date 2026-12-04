<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi ubah tanggal meninggal pada pengajuan ahli waris (FR-018, D-5).
 * Hak akses diperiksa di PengajuanAhliWarisPolicy::update.
 */
class UbahTanggalMeninggalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['tanggal_meninggal' => ['required', 'date', 'before_or_equal:today']];
    }

    public function messages(): array
    {
        return [
            'tanggal_meninggal.required' => 'Tanggal meninggal wajib diisi.',
            'tanggal_meninggal.date' => 'Tanggal meninggal tidak valid.',
            'tanggal_meninggal.before_or_equal' => 'Tanggal meninggal tidak boleh setelah hari ini.',
        ];
    }
}
