<?php

namespace App\Http\Requests;

use App\Enums\JenisKelamin;
use App\Enums\StatusPendaftar;
use App\Models\JenisVeteran;
use App\Models\Kategori;
use App\Support\Penggolongan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Validasi isian cavet untuk tambah dan ubah (FR-003, NFR-S5).
 * Isian mengikuti FV-1. Predikat dikirim sebagai jenis_veteran_id, lalu CavetService mengubahnya
 * menjadi golongan bersama masa bakti (FR-024). Riwayat perjuangan, tanggal meninggal Anumerta,
 * dan ahli waris boleh kosong saat draft dan diperiksa saat Teruskan (FR-006).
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
            'alamat' => ['required', 'string', 'max:1000'],
            'provinsi_id' => ['required', 'integer', 'exists:provinsi,id'],
            'tanggal_pendaftaran' => ['required', 'date', 'before_or_equal:today'],
            'jenis_veteran_id' => ['required', 'integer', 'exists:jenis_veteran,id'],
            'masa_bakti_tahun' => ['nullable', 'integer', 'min:0', 'max:99'],
            'masa_bakti_bulan' => ['nullable', 'integer', 'min:0', 'max:11'],
            'tanggal_meninggal' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:tanggal_lahir'],
            'riwayat_perjuangan' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** Aturan yang bergantung pada predikat: masa bakti, batas golongan, dan kategori Perdamaian. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->hasAny(['jenis_veteran_id', 'kategori_id', 'masa_bakti_tahun', 'masa_bakti_bulan'])) {
                return;
            }

            $jenis = JenisVeteran::find($this->integer('jenis_veteran_id'));
            $tahun = $this->filled('masa_bakti_tahun') ? $this->integer('masa_bakti_tahun') : null;
            $bulan = $this->filled('masa_bakti_bulan') ? $this->integer('masa_bakti_bulan') : null;
            $total = Penggolongan::totalBulan($tahun, $bulan);

            if ($total === null && Penggolongan::butuhMasaBakti($jenis->kode)) {
                $validator->errors()->add('masa_bakti_tahun', 'Masa bakti wajib diisi untuk predikat '.$jenis->nama.'.');
            } elseif (Penggolongan::kodeGolongan($jenis->kode, $total) === null) {
                $validator->errors()->add('masa_bakti_tahun',
                    'Masa bakti belum mencapai golongan terendah predikat '.$jenis->nama.' (minimal '.Penggolongan::batasTerendah($jenis->kode).').');
            }

            // BR-32: Perdamaian berasal dari pasukan misi PBB, jadi bukan kategori Umum.
            if ($jenis->perdamaian() && Kategori::whereKey($this->integer('kategori_id'))->value('kode') === 'UMUM') {
                $validator->errors()->add('kategori_id', 'Predikat '.$jenis->nama.' hanya untuk kategori AD, AL, AU, Polri, atau PNS.');
            }
        });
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
            'tanggal_pendaftaran.date' => 'Tanggal pendaftaran tidak valid.',
            'tanggal_pendaftaran.before_or_equal' => 'Tanggal pendaftaran tidak boleh setelah hari ini.',
            'masa_bakti_tahun.min' => 'Masa bakti tidak boleh negatif.',
            'masa_bakti_tahun.max' => 'Masa bakti paling banyak 99 tahun.',
            'masa_bakti_bulan.min' => 'Bulan masa bakti tidak boleh negatif.',
            'masa_bakti_bulan.max' => 'Bulan masa bakti bernilai 0 sampai 11.',
            'masa_bakti_tahun.integer' => 'Masa bakti harus berupa angka.',
            'masa_bakti_bulan.integer' => 'Bulan masa bakti harus berupa angka.',
            'tanggal_meninggal.date' => 'Tanggal meninggal tidak valid.',
            'tanggal_meninggal.before_or_equal' => 'Tanggal meninggal tidak boleh setelah hari ini.',
            'tanggal_meninggal.after_or_equal' => 'Tanggal meninggal tidak boleh sebelum tanggal lahir.',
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
            'alamat' => 'alamat',
            'provinsi_id' => 'provinsi domisili',
            'tanggal_pendaftaran' => 'tanggal pendaftaran',
            'jenis_veteran_id' => 'predikat',
            'masa_bakti_tahun' => 'masa bakti',
            'masa_bakti_bulan' => 'bulan masa bakti',
            'tanggal_meninggal' => 'tanggal meninggal',
            'riwayat_perjuangan' => 'riwayat perjuangan',
        ];
    }
}
