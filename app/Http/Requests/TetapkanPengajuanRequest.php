<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi hasil sidang pengajuan ahli waris oleh Admin Pusat (FR-020).
 * Hak akses diperiksa di PengajuanAhliWarisPolicy::tetapkan.
 */
class TetapkanPengajuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hasil' => ['required', Rule::in(['DISETUJUI', 'DITOLAK'])],
            // TODO validasi: Q-19 (siapa yang boleh melihat alasan penolakan)
            'alasan' => ['nullable', 'required_if:hasil,DITOLAK', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'hasil.required' => 'Pilih hasil sidang.',
            'hasil.in' => 'Pilih hasil Disetujui atau Ditolak.',
            'alasan.required_if' => 'Alasan penolakan wajib diisi.',
            'alasan.max' => 'Alasan paling banyak 2000 karakter.',
        ];
    }
}
