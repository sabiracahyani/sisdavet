<?php

namespace App\Http\Requests;

use App\Enums\HasilPenetapan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pencatatan hasil sidang penetapan (FR-013).
 * Data sidang disimpan di penetapan_cavet tanpa tabel sidang terpisah. TODO validasi: Q-05
 * Hak akses diperiksa di CavetPolicy::tetapkan.
 */
class TetapkanHasilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hasil' => ['required', Rule::enum(HasilPenetapan::class)],
            'tanggal_sidang' => ['required', 'date', 'before_or_equal:today'],
            'nomor_berita_acara' => ['required', 'string', 'max:100'],
            'golongan_id' => ['nullable', 'required_if:hasil,MS', 'integer', 'exists:golongan,id'],
            'alasan_tms' => ['nullable', 'required_if:hasil,TMS', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'hasil.required' => 'Pilih hasil sidang.',
            'hasil.enum' => 'Pilih hasil sidang.',
            'tanggal_sidang.required' => 'Tanggal sidang wajib diisi.',
            'tanggal_sidang.date' => 'Tanggal sidang tidak valid.',
            'tanggal_sidang.before_or_equal' => 'Tanggal sidang tidak boleh setelah hari ini.',
            'nomor_berita_acara.required' => 'Nomor berita acara wajib diisi.',
            'nomor_berita_acara.max' => 'Nomor berita acara paling banyak 100 karakter.',
            'golongan_id.required_if' => 'Pilih golongan untuk hasil Memenuhi syarat.',
            'golongan_id.integer' => 'Golongan yang dipilih tidak tersedia.',
            'golongan_id.exists' => 'Golongan yang dipilih tidak tersedia.',
            'alasan_tms.required_if' => 'Alasan wajib diisi untuk hasil Tidak memenuhi syarat.',
            'alasan_tms.max' => 'Alasan paling banyak 2000 karakter.',
        ];
    }
}
