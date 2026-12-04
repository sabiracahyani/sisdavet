<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi isian ahli waris (FR-018, NFR-S5). Dipakai saat membuat pengajuan dan saat menambah ahli waris.
 * Saat membuat pengajuan, veteran dan tanggal meninggal ikut divalidasi.
 * Daftar isian final [Perlu Validasi Pusvet]. TODO validasi: Q-19
 * Hak akses diperiksa di PengajuanAhliWarisPolicy.
 */
class SimpanAhliWarisRequest extends FormRequest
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
        $aturan = [
            'nama' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'alamat' => ['required', 'string', 'max:1000'],
            'hubungan_keluarga_id' => ['required', 'integer', 'exists:hubungan_keluarga,id'],
        ];

        if ($this->routeIs('ahli-waris.store')) {
            $aturan['veteran_id'] = ['required', 'integer', 'exists:veteran,id'];
            // Boleh kosong saat draft, wajib saat Teruskan TP-II (D-5).
            $aturan['tanggal_meninggal'] = ['nullable', 'date', 'before_or_equal:today'];
        }

        return $aturan;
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
            'tanggal_meninggal.date' => 'Tanggal meninggal tidak valid.',
            'tanggal_meninggal.before_or_equal' => 'Tanggal meninggal tidak boleh setelah hari ini.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama ahli waris',
            'nik' => 'NIK',
            'tanggal_lahir' => 'tanggal lahir',
            'alamat' => 'alamat',
            'hubungan_keluarga_id' => 'hubungan dengan veteran',
            'veteran_id' => 'veteran',
            'tanggal_meninggal' => 'tanggal meninggal',
        ];
    }

    /** @return array{nik: string, nama: string, tanggal_lahir: string, alamat: string, hubungan_keluarga_id: int, tanggal_meninggal?: string|null} */
    public function dataAhliWaris(): array
    {
        $data = $this->safe()->only(['nama', 'nik', 'tanggal_lahir', 'alamat', 'hubungan_keluarga_id', 'tanggal_meninggal']);
        $data['hubungan_keluarga_id'] = (int) $data['hubungan_keluarga_id'];

        return $data;
    }
}
