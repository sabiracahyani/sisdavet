<?php

namespace App\Http\Requests;

use App\Enums\JenisKelamin;
use App\Enums\StatusPendaftar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi isian cavet untuk tambah dan ubah (FR-003, NFR-S5).
 * Isian mengikuti A-02 dan FV-1. Usul golongan dan riwayat perjuangan boleh kosong saat draft,
 * diperiksa saat Teruskan (Sprint 3). TODO validasi: Q-13
 * Hak akses diperiksa di CavetPolicy.
 */
class SimpanCavetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Spasi di sekitar NIK sering ikut tersalin, jadi dibuang sebelum diperiksa.
        $this->merge(['nik' => preg_replace('/\s+/', '', (string) $this->input('nik'))]);
    }

    public function rules(): array
    {
        return [
            'nik' => ['required', 'digits:16'],
            'nama' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'jenis_kelamin' => ['required', Rule::enum(JenisKelamin::class)],
            'kategori_id' => ['required', 'integer', 'exists:kategori,id'],
            'nrp_nip' => ['nullable', 'string', 'max:30'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'status_pendaftar' => ['nullable', Rule::enum(StatusPendaftar::class)],
            'predikat' => ['nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:1000'],
            'provinsi_id' => ['required', 'integer', 'exists:provinsi,id'],
            'riwayat_perjuangan' => ['nullable', 'string', 'max:5000'],
            'usul_golongan_id' => ['nullable', 'integer', 'exists:golongan,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'max' => ':Attribute paling banyak :max karakter.',
            'exists' => ':Attribute yang dipilih tidak tersedia.',
            'integer' => ':Attribute yang dipilih tidak tersedia.',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'jenis_kelamin.enum' => 'Pilih jenis kelamin.',
            'status_pendaftar.enum' => 'Status pendaftar yang dipilih tidak tersedia.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'nama' => 'nama lengkap',
            'tempat_lahir' => 'tempat lahir',
            'tanggal_lahir' => 'tanggal lahir',
            'jenis_kelamin' => 'jenis kelamin',
            'kategori_id' => 'kategori pemohon',
            'nrp_nip' => 'NRP atau NIP',
            'pekerjaan' => 'pekerjaan',
            'status_pendaftar' => 'status pendaftar',
            'predikat' => 'predikat',
            'alamat' => 'alamat',
            'provinsi_id' => 'provinsi domisili',
            'riwayat_perjuangan' => 'riwayat perjuangan',
            'usul_golongan_id' => 'usul golongan',
        ];
    }
}
