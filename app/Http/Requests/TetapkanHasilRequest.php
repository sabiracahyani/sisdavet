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
            // Koreksi masa bakti oleh Admin Pusat (FR-013). Golongan dihitung ulang di PenetapanService.
            'masa_bakti_tahun' => ['nullable', 'integer', 'min:0', 'max:99'],
            'masa_bakti_bulan' => ['nullable', 'integer', 'min:0', 'max:11'],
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
            'masa_bakti_tahun.integer' => 'Masa bakti harus berupa angka.',
            'masa_bakti_tahun.min' => 'Masa bakti tidak boleh negatif.',
            'masa_bakti_tahun.max' => 'Masa bakti paling banyak 99 tahun.',
            'masa_bakti_bulan.integer' => 'Bulan masa bakti harus berupa angka.',
            'masa_bakti_bulan.min' => 'Bulan masa bakti tidak boleh negatif.',
            'masa_bakti_bulan.max' => 'Bulan masa bakti bernilai 0 sampai 11.',
            'alasan_tms.required_if' => 'Alasan wajib diisi untuk hasil Tidak memenuhi syarat.',
            'alasan_tms.max' => 'Alasan paling banyak 2000 karakter.',
        ];
    }
}
