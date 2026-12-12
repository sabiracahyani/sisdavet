<?php

namespace App\Http\Requests;

use App\Support\TemaToken;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi token Theme Guide. Peran diperiksa middleware peran:PUSAT pada rute.
 * Hanya token yang terdaftar di TemaToken::DEFINISI yang diterima, dan nilainya dibatasi
 * (hex 6 digit, ukuran bulat dalam rentang, pilihan font dan bayangan dari daftar).
 */
class SimpanTemaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return TemaToken::aturanValidasi();
    }

    public function attributes(): array
    {
        return array_map(fn ($def) => $def['label'], TemaToken::DEFINISI);
    }

    public function messages(): array
    {
        return [
            'regex' => ':attribute harus berupa kode warna hex 6 digit, misalnya #660B05.',
            'between' => ':attribute harus di antara :min dan :max px.',
        ];
    }
}
