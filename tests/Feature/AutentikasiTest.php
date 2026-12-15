<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-001 Autentikasi pengguna (UC-01).
class AutentikasiTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    public function test_halaman_masuk_tampil_tanpa_registrasi_dan_lupa_kata_sandi(): void
    {
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Sistem Informasi Terpusat Data Veteran')
            ->assertSee('Ingat saya')
            ->assertDontSee('Daftar')
            ->assertDontSee('Lupa kata sandi?')
            // Tombol mata untuk menampilkan kata sandi, terhubung ke isiannya.
            ->assertSee('data-intip-sandi', false)
            ->assertSee('aria-controls="password" aria-pressed="false" aria-label="Tampilkan kata sandi"', false);

        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_tiga_peran_berhasil_masuk_dan_diarahkan_ke_dashboard_perannya(): void
    {
        $harapan = [
            'admin.pusat' => 'Admin Pusat',
            'operator.tp1' => 'Operator TP-I',
            'operator.tp2' => 'Operator TP-II',
        ];

        foreach ($harapan as $username => $labelPeran) {
            $this->post('/masuk', ['username' => $username, 'password' => DemoSeeder::KATA_SANDI_DEMO])
                ->assertRedirect(route('dashboard'));

            $this->assertAuthenticatedAs($this->pengguna($username));

            $this->get(route('dashboard'))->assertOk()->assertSee($labelPeran);

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_kata_sandi_salah_ditolak_dengan_pesan_jelas(): void
    {
        $this->from('/masuk')
            ->post('/masuk', ['username' => 'operator.tp2', 'password' => 'salah-sekali'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['username' => 'Username atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_username_tidak_dikenal_ditolak_dengan_pesan_yang_sama(): void
    {
        $this->post('/masuk', ['username' => 'tidak.ada', 'password' => DemoSeeder::KATA_SANDI_DEMO])
            ->assertSessionHasErrors(['username' => 'Username atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        $this->pengguna('operator.tp2')->update(['aktif' => false]);

        $this->post('/masuk', ['username' => 'operator.tp2', 'password' => DemoSeeder::KATA_SANDI_DEMO])
            ->assertSessionHasErrors(['username' => 'Akun ini nonaktif. Hubungi Admin Pusat untuk mengaktifkannya.']);

        $this->assertGuest();
    }

    public function test_isian_kosong_ditolak_dengan_pesan_per_isian(): void
    {
        $this->post('/masuk', ['username' => '', 'password' => ''])
            ->assertSessionHasErrors([
                'username' => 'Username wajib diisi.',
                'password' => 'Kata sandi wajib diisi.',
            ]);
    }

    public function test_percobaan_berulang_dibatasi(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['username' => 'operator.tp2', 'password' => 'salah']);
        }

        $respons = $this->post('/masuk', ['username' => 'operator.tp2', 'password' => DemoSeeder::KATA_SANDI_DEMO]);

        $respons->assertSessionHasErrors('username');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('username'));
        $this->assertGuest();
    }

    public function test_ingat_saya_memasang_cookie_hanya_bila_dicentang(): void
    {
        $namaCookie = Auth::guard('web')->getRecallerName();

        $this->post('/masuk', ['username' => 'operator.tp2', 'password' => DemoSeeder::KATA_SANDI_DEMO])
            ->assertRedirect(route('dashboard'))
            ->assertCookieMissing($namaCookie);
        $this->post(route('logout'));

        $this->post('/masuk', ['username' => 'operator.tp2', 'password' => DemoSeeder::KATA_SANDI_DEMO, 'ingat' => '1'])
            ->assertRedirect(route('dashboard'))
            ->assertCookie($namaCookie);
        $this->assertNotNull($this->pengguna('operator.tp2')->fresh()->remember_token);
    }

    public function test_cookie_ingat_saya_tidak_berlaku_untuk_akun_nonaktif(): void
    {
        $pengguna = $this->pengguna('operator.tp2');
        $pengguna->forceFill(['remember_token' => 'token-uji-ingat'])->save();
        $penyedia = Auth::createUserProvider('users');

        $this->assertTrue($pengguna->is($penyedia->retrieveByToken($pengguna->id, 'token-uji-ingat')));

        $pengguna->update(['aktif' => false]);
        $this->assertNull($penyedia->retrieveByToken($pengguna->id, 'token-uji-ingat'));
    }

    public function test_halaman_selain_masuk_tidak_dapat_diakses_tanpa_autentikasi(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/')->assertRedirect('/dashboard');
        $this->post('/keluar')->assertRedirect(route('login'));
    }

    public function test_pengguna_yang_sudah_masuk_diarahkan_dari_halaman_masuk_ke_dashboard(): void
    {
        $this->actingAs($this->pengguna('operator.tp1'))
            ->get('/masuk')
            ->assertRedirect(route('dashboard'));
    }
}
