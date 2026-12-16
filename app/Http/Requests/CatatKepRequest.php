<?php

namespace App\Http\Requests;

use App\Models\Veteran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Pencatatan KEP Menhan pada data veteran (FR-026). Nomor KEP boleh dipakai banyak veteran,
 * tetapi nomor urut dalam satu KEP tidak boleh ganda. Hak akses diperiksa di VeteranPolicy::catatKep.
 */
class CatatKepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nomor_kep' => trim((string) $this->input('nomor_kep'))]);
    }

    public function rules(): array
    {
        /** @var Veteran $veteran */
        $veteran = $this->route('veteran');

        return [
            'nomor_kep' => ['required', 'string', 'max:60'],
            'tanggal_kep' => ['required', 'date', 'before_or_equal:today'],
            'nomor_urut_kep' => [
                'required', 'integer', 'min:1', 'max:100000',
                Rule::unique('veteran', 'nomor_urut_kep')->where('nomor_kep', $this->input('nomor_kep'))->ignore($veteran->id),
            ],
        ];
    }

    /** KEP terbit setelah sidang, jadi tanggalnya tidak boleh sebelum tanggal sidang penetapan. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('tanggal_kep')) {
                return;
            }

            $tanggalSidang = $this->route('veteran')->cavet->penetapan?->tanggal_sidang;
            if ($tanggalSidang && $this->date('tanggal_kep')->lt($tanggalSidang)) {
                $validator->errors()->add('tanggal_kep', 'Tanggal KEP tidak boleh sebelum tanggal sidang ('.$tanggalSidang->translatedFormat('j F Y').').');
            }
        });
    }

    public function messages(): array
    {
        return [
            'nomor_kep.required' => 'Nomor KEP wajib diisi.',
            'nomor_kep.max' => 'Nomor KEP paling banyak 60 karakter.',
            'tanggal_kep.required' => 'Tanggal KEP wajib diisi.',
            'tanggal_kep.date' => 'Tanggal KEP tidak valid.',
            'tanggal_kep.before_or_equal' => 'Tanggal KEP tidak boleh setelah hari ini.',
            'nomor_urut_kep.required' => 'Nomor urut dalam KEP wajib diisi.',
            'nomor_urut_kep.integer' => 'Nomor urut harus berupa angka.',
            'nomor_urut_kep.min' => 'Nomor urut paling kecil 1.',
            'nomor_urut_kep.max' => 'Nomor urut terlalu besar.',
            'nomor_urut_kep.unique' => 'Nomor urut ini sudah dipakai veteran lain pada KEP yang sama.',
        ];
    }
}
