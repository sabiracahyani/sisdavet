<?php

namespace Tests\Feature;

use App\Support\TemaToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// Theme Guide: alat pengembang lokal di luar PRD. Berkas asli tidak pernah disentuh;
// pengujian memakai salinan app.css dan DESIGN.md di folder sementara.
class ThemeGuideTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    private string $css;

    private string $design;

    private string $hashAsli;

    protected function setUp(): void
    {
        parent::setUp();

        $folder = sys_get_temp_dir().'/sisdavet-tema-'.uniqid();
        mkdir($folder);
        $this->css = $folder.'/app.css';
        $this->design = $folder.'/DESIGN.md';
        copy(resource_path('css/app.css'), $this->css);
        copy(base_path('docs/DESIGN.md'), $this->design);
        $this->hashAsli = md5_file(resource_path('css/app.css')).md5_file(base_path('docs/DESIGN.md'));

        $this->app->instance(TemaToken::class, new TemaToken($this->css, $this->design));
    }

    protected function tearDown(): void
    {
        // Berkas asli di repo tidak boleh berubah oleh pengujian mana pun.
        $this->assertSame($this->hashAsli, md5_file(resource_path('css/app.css')).md5_file(base_path('docs/DESIGN.md')));
        @unlink($this->css);
        @unlink($this->design);
        @rmdir(dirname($this->css));

        parent::tearDown();
    }

    /** Lingkungan pengujian bukan local, jadi rute didaftarkan manual seperti yang dilakukan routes/web.php di lokal. */
    private function daftarkanRute(): void
    {
        Route::middleware('web')->group(base_path('routes/theme-guide.php'));
        app('router')->getRoutes()->refreshNameLookups();
    }

    private function nilaiDengan(array $ubah): array
    {
        return array_replace((new TemaToken($this->css, $this->design))->nilai(), $ubah);
    }

    public function test_rute_tidak_terdaftar_di_luar_lingkungan_lokal(): void
    {
        $this->assertFalse(Route::has('theme-guide.index'));
        $this->actingAs($this->pengguna('admin.pusat'))->get('/theme-guide')->assertNotFound();
    }

    public function test_hanya_admin_pusat_yang_dapat_membuka(): void
    {
        $this->daftarkanRute();

        $this->get('/theme-guide')->assertRedirect('/masuk');
        $this->actingAs($this->pengguna('operator.tp2'))->get('/theme-guide')->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp1'))->post('/theme-guide', $this->nilaiDengan([]))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp1'))->post('/theme-guide/bawaan')->assertForbidden();

        $this->actingAs($this->pengguna('admin.pusat'))->get('/theme-guide')
            ->assertOk()
            ->assertSee('Theme Guide')
            ->assertSee('value="#660B05"', false)
            ->assertSee('Pemeriksaan kontras')
            ->assertSee('Pratinjau komponen');
    }

    public function test_tidak_ada_tautan_theme_guide_di_menu(): void
    {
        $this->daftarkanRute();

        $this->actingAs($this->pengguna('admin.pusat'))->get('/dashboard')
            ->assertOk()
            ->assertDontSee('theme-guide')
            ->assertDontSee('Theme Guide');
    }

    public function test_simpan_memperbarui_app_css_dan_design_md(): void
    {
        $this->daftarkanRute();

        $this->actingAs($this->pengguna('admin.pusat'))
            ->postJson('/theme-guide', $this->nilaiDengan([
                'primary' => '#7a1f10',
                'status-draft-foreground' => '#000000',
                'text-sm' => 15,
                'spacing' => 5,
                'radius' => 10,
                'font-sans' => 'sistem',
                'shadow-dialog' => 'tipis',
            ]))
            ->assertOk()
            ->assertJson(['tidak_ditemukan' => []]);

        $css = file_get_contents($this->css);
        $this->assertStringContainsString('--primary: #7A1F10;', $css);
        $this->assertStringContainsString('--text-sm: 0.9375rem;', $css);
        $this->assertStringContainsString('--spacing: 0.3125rem;', $css);
        $this->assertStringContainsString('--radius: 0.625rem;', $css);
        $this->assertStringContainsString('--font-sans: system-ui, sans-serif;', $css);
        $this->assertStringContainsString('--shadow-dialog: '.TemaToken::BAYANGAN['tipis']['css'].';', $css);
        // Token yang tidak diubah tetap, termasuk yang namanya diawali nama token lain.
        $this->assertStringContainsString('--primary-foreground: #FFFFFF;', $css);
        $this->assertStringContainsString('--sidebar-primary: #660B05;', $css);
        $this->assertStringContainsString('--color-primary: var(--primary);', $css);
        $this->assertStringContainsString('--radius-md: var(--radius);', $css);

        $md = file_get_contents($this->design);
        $this->assertStringContainsString('| `--primary` | `#7A1F10` |', $md);
        $this->assertStringContainsString('| Primary foreground di atas primary (tombol utama) | '.TemaToken::formatRasio(TemaToken::rasioKontras('#FFFFFF', '#7A1F10')).' |', $md);
        // Rasio tag draft dihitung ulang dari warna baru.
        $this->assertStringContainsString('| Draft | `--status-draft` | `#E5E7EB` | `#000000` | '.TemaToken::formatRasio(TemaToken::rasioKontras('#000000', '#E5E7EB')).' |', $md);
        $this->assertStringContainsString('- Skala huruf: 12 (info kecil), 15 (isi dan tabel)', $md);
        $this->assertStringContainsString('- Satuan dasar jarak 5 px.', $md);
        $this->assertStringContainsString('- `--radius` 10 px untuk input dan tombol. `--radius-kartu` 8 px untuk kartu', $md);
        $this->assertStringContainsString('dialog memakai `--shadow-dialog` tingkat tipis', $md);
        $this->assertStringContainsString('- Keluarga huruf: Font sistem', $md);
        $this->assertSame(1, substr_count($md, '<!-- tema:mulai -->'));
    }

    public function test_nilai_tidak_sah_ditolak_dan_berkas_tidak_berubah(): void
    {
        $this->daftarkanRute();
        $sebelum = md5_file($this->css).md5_file($this->design);
        $pusat = $this->pengguna('admin.pusat');

        $this->actingAs($pusat)->postJson('/theme-guide', $this->nilaiDengan(['foreground' => 'merah']))
            ->assertStatus(422)->assertJsonValidationErrors('foreground');
        $this->actingAs($pusat)->postJson('/theme-guide', $this->nilaiDengan(['radius' => 40]))
            ->assertStatus(422)->assertJsonValidationErrors('radius');
        $this->actingAs($pusat)->postJson('/theme-guide', $this->nilaiDengan(['font-sans' => 'x;} body{display:none']))
            ->assertStatus(422)->assertJsonValidationErrors('font-sans');

        // Tanpa JavaScript: kembali ke halaman dengan pesan galat.
        $this->actingAs($pusat)->from('/theme-guide')->post('/theme-guide', $this->nilaiDengan(['spacing' => 1]))
            ->assertRedirect('/theme-guide')->assertSessionHasErrors('spacing');

        $this->assertSame($sebelum, md5_file($this->css).md5_file($this->design));
    }

    public function test_kembalikan_ke_bawaan_dan_simpan_bawaan_tidak_mengubah_design(): void
    {
        $this->daftarkanRute();
        $designAwal = file_get_contents($this->design);
        $cssAwal = file_get_contents($this->css);
        $pusat = $this->pengguna('admin.pusat');

        $this->actingAs($pusat)->post('/theme-guide', $this->nilaiDengan(['background' => '#FFFFFF', 'radius' => 2]))
            ->assertRedirect('/theme-guide')->assertSessionHas('berhasil');
        $this->assertNotSame($designAwal, file_get_contents($this->design));

        $this->actingAs($pusat)->post('/theme-guide/bawaan')
            ->assertRedirect('/theme-guide')
            ->assertSessionHas('berhasil', 'Semua token dikembalikan ke nilai bawaan.');

        // Nilai bawaan menghasilkan berkas yang sama persis dengan isi repo saat ini.
        $this->assertSame($cssAwal, file_get_contents($this->css));
        $this->assertSame($designAwal, file_get_contents($this->design));
    }

    public function test_css_runtime_hanya_memuat_token_terdaftar(): void
    {
        file_put_contents($this->css, str_replace(
            '--radius: 0.25rem;',
            "--radius: 0.25rem;\n  --warna-liar: red;",
            file_get_contents($this->css),
        ));

        $runtime = app(TemaToken::class)->cssRuntime();

        $this->assertStringStartsWith(':root{', $runtime);
        $this->assertStringContainsString('--primary: #660B05;', $runtime);
        $this->assertStringContainsString('--status-ms: #DEFBE6;', $runtime);
        $this->assertStringContainsString('--spacing: 0.25rem;', $runtime);
        $this->assertStringNotContainsString('warna-liar', $runtime);
    }
}
