<?php

namespace App\Http\Requests\Auth;

use App\Models\Pengguna;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MasukRequest extends FormRequest
{
    /** Batas percobaan masuk per username dan alamat IP. */
    private const BATAS_PERCOBAAN = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
            'ingat' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username paling panjang 50 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    /**
     * Memeriksa kredensial dan status aktif, lalu memasukkan pengguna (FR-001).
     * Akun nonaktif ditolak dengan pesan tersendiri setelah kata sandi terbukti benar,
     * agar status akun tidak terbaca oleh orang yang tidak tahu kata sandinya.
     */
    public function autentikasi(): void
    {
        $this->pastikanTidakDibatasi();

        $pengguna = Pengguna::where('username', $this->string('username')->trim()->toString())->first();

        if ($pengguna === null || ! Hash::check($this->string('password')->toString(), $pengguna->password)) {
            RateLimiter::hit($this->kunciBatas());

            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        if (! $pengguna->aktif) {
            RateLimiter::hit($this->kunciBatas());

            throw ValidationException::withMessages([
                'username' => 'Akun ini nonaktif. Hubungi Admin Pusat untuk mengaktifkannya.',
            ]);
        }

        // "Ingat saya" memakai kolom pengguna.remember_token (Appendix B PRD).
        Auth::login($pengguna, $this->boolean('ingat'));
        RateLimiter::clear($this->kunciBatas());
    }

    private function pastikanTidakDibatasi(): void
    {
        if (! RateLimiter::tooManyAttempts($this->kunciBatas(), self::BATAS_PERCOBAAN)) {
            return;
        }

        event(new Lockout($this));

        $detik = RateLimiter::availableIn($this->kunciBatas());

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.",
        ]);
    }

    private function kunciBatas(): string
    {
        return Str::lower($this->string('username')->toString()).'|'.$this->ip();
    }
}
