<?php

namespace App\Support;

use RuntimeException;

/**
 * Token tampilan untuk halaman Theme Guide (alat pengembang lokal, di luar PRD).
 *
 * Sumber kebenaran tetap resources/css/app.css: variabel di blok :root (warna bergaya shadcn, warna tag status,
 * --radius, bayangan) dan blok @theme (huruf dan jarak). Kelas ini membaca nilainya, menulis nilai baru hanya
 * untuk token yang terdaftar di DEFINISI, lalu menulis ulang bagian token di docs/DESIGN.md
 * (di antara penanda tema:mulai dan tema:selesai).
 *
 * Nilai "form" adalah nilai yang dilihat pengguna: hex untuk warna, px bulat untuk ukuran,
 * dan kunci pilihan untuk font dan bayangan. Nilai "css" adalah yang tertulis di app.css.
 */
class TemaToken
{
    public const GRUP = [
        'warna' => 'Warna utama',
        'sidebar' => 'Warna sidebar',
        'status' => 'Warna tag status',
        'tipografi' => 'Tipografi',
        'jarak' => 'Jarak',
        'radius' => 'Sudut membulat',
        'bayangan' => 'Bayangan',
    ];

    /** Pilihan font. Hanya Inter yang dipasang lewat npm, sisanya font bawaan sistem. */
    public const FONT = [
        'inter' => ['label' => 'Inter (bawaan)', 'css' => "'Inter', system-ui, sans-serif"],
        'sistem' => ['label' => 'Font sistem', 'css' => 'system-ui, sans-serif'],
        'arial' => ['label' => 'Arial', 'css' => 'Arial, Helvetica, sans-serif'],
    ];

    /** Tingkat bayangan. Nilainya sama dengan bayangan 2xs, sm, md, dan lg bawaan Tailwind. */
    public const BAYANGAN = [
        'tanpa' => ['label' => 'Tanpa', 'css' => 'none'],
        'minimal' => ['label' => 'Minimal', 'css' => '0 1px rgb(0 0 0 / 0.05)'],
        'tipis' => ['label' => 'Tipis', 'css' => '0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1)'],
        'sedang' => ['label' => 'Sedang', 'css' => '0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1)'],
        'tebal' => ['label' => 'Tebal', 'css' => '0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)'],
    ];

    /**
     * Daftar token yang boleh diubah, berurutan seperti di halaman.
     * Kunci = nama variabel CSS tanpa "--". Bawaan dalam nilai form.
     */
    public const DEFINISI = [
        'background' => ['grup' => 'warna', 'label' => 'Background', 'pakai' => 'Latar halaman', 'jenis' => 'warna', 'bawaan' => '#F7F7F8'],
        'foreground' => ['grup' => 'warna', 'label' => 'Foreground', 'pakai' => 'Teks utama', 'jenis' => 'warna', 'bawaan' => '#1F2937'],
        'card' => ['grup' => 'warna', 'label' => 'Card', 'pakai' => 'Latar kartu, tabel, form', 'jenis' => 'warna', 'bawaan' => '#FFFFFF'],
        'card-foreground' => ['grup' => 'warna', 'label' => 'Card foreground', 'pakai' => 'Teks di kartu', 'jenis' => 'warna', 'bawaan' => '#1F2937'],
        'popover' => ['grup' => 'warna', 'label' => 'Popover', 'pakai' => 'Latar daftar melayang', 'jenis' => 'warna', 'bawaan' => '#FFFFFF'],
        'popover-foreground' => ['grup' => 'warna', 'label' => 'Popover foreground', 'pakai' => 'Teks daftar melayang', 'jenis' => 'warna', 'bawaan' => '#1F2937'],
        'primary' => ['grup' => 'warna', 'label' => 'Primary', 'pakai' => 'Tombol utama, tautan, logo', 'jenis' => 'warna', 'bawaan' => '#660B05'],
        'primary-foreground' => ['grup' => 'warna', 'label' => 'Primary foreground', 'pakai' => 'Teks di atas primary', 'jenis' => 'warna', 'bawaan' => '#FFFFFF'],
        'secondary' => ['grup' => 'warna', 'label' => 'Secondary', 'pakai' => 'Hover tombol sekunder', 'jenis' => 'warna', 'bawaan' => '#F3F4F6'],
        'secondary-foreground' => ['grup' => 'warna', 'label' => 'Secondary foreground', 'pakai' => 'Teks di atas secondary', 'jenis' => 'warna', 'bawaan' => '#1F2937'],
        'muted' => ['grup' => 'warna', 'label' => 'Muted', 'pakai' => 'Hover baris tabel dan menu', 'jenis' => 'warna', 'bawaan' => '#F3F4F6'],
        'muted-foreground' => ['grup' => 'warna', 'label' => 'Muted foreground', 'pakai' => 'Teks pendukung, header tabel', 'jenis' => 'warna', 'bawaan' => '#6B7280'],
        'accent' => ['grup' => 'warna', 'label' => 'Accent', 'pakai' => 'Tint marun, sorotan pilihan', 'jenis' => 'warna', 'bawaan' => '#F7ECEB'],
        'accent-foreground' => ['grup' => 'warna', 'label' => 'Accent foreground', 'pakai' => 'Teks di atas accent', 'jenis' => 'warna', 'bawaan' => '#660B05'],
        'destructive' => ['grup' => 'warna', 'label' => 'Destructive', 'pakai' => 'Tombol tolak (garis), pesan galat', 'jenis' => 'warna', 'bawaan' => '#A2191F'],
        'border' => ['grup' => 'warna', 'label' => 'Border', 'pakai' => 'Garis kartu, tabel, pemisah', 'jenis' => 'warna', 'bawaan' => '#E5E7EB'],
        'input' => ['grup' => 'warna', 'label' => 'Input', 'pakai' => 'Batas isian dan tombol sekunder', 'jenis' => 'warna', 'bawaan' => '#D1D5DB'],
        'ring' => ['grup' => 'warna', 'label' => 'Ring', 'pakai' => 'Cincin fokus', 'jenis' => 'warna', 'bawaan' => '#660B05'],

        'sidebar' => ['grup' => 'sidebar', 'label' => 'Sidebar', 'pakai' => 'Latar sidebar', 'jenis' => 'warna', 'bawaan' => '#FFFFFF'],
        'sidebar-foreground' => ['grup' => 'sidebar', 'label' => 'Sidebar foreground', 'pakai' => 'Teks menu', 'jenis' => 'warna', 'bawaan' => '#1F2937'],
        'sidebar-primary' => ['grup' => 'sidebar', 'label' => 'Sidebar primary', 'pakai' => 'Cadangan, belum dipakai', 'jenis' => 'warna', 'bawaan' => '#660B05'],
        'sidebar-primary-foreground' => ['grup' => 'sidebar', 'label' => 'Sidebar primary foreground', 'pakai' => 'Cadangan, belum dipakai', 'jenis' => 'warna', 'bawaan' => '#FFFFFF'],
        'sidebar-accent' => ['grup' => 'sidebar', 'label' => 'Sidebar accent', 'pakai' => 'Latar menu aktif', 'jenis' => 'warna', 'bawaan' => '#F7ECEB'],
        'sidebar-accent-foreground' => ['grup' => 'sidebar', 'label' => 'Sidebar accent foreground', 'pakai' => 'Teks menu aktif', 'jenis' => 'warna', 'bawaan' => '#660B05'],
        'sidebar-border' => ['grup' => 'sidebar', 'label' => 'Sidebar border', 'pakai' => 'Garis sidebar', 'jenis' => 'warna', 'bawaan' => '#E5E7EB'],
        'sidebar-ring' => ['grup' => 'sidebar', 'label' => 'Sidebar ring', 'pakai' => 'Cadangan, belum dipakai', 'jenis' => 'warna', 'bawaan' => '#660B05'],

        'status-draft' => ['grup' => 'status', 'label' => 'Draft, latar', 'jenis' => 'warna', 'bawaan' => '#E5E7EB'],
        'status-draft-foreground' => ['grup' => 'status', 'label' => 'Draft, teks', 'jenis' => 'warna', 'bawaan' => '#374151'],
        'status-proses' => ['grup' => 'status', 'label' => 'Dalam proses, latar', 'jenis' => 'warna', 'bawaan' => '#D0E2FF'],
        'status-proses-foreground' => ['grup' => 'status', 'label' => 'Dalam proses, teks', 'jenis' => 'warna', 'bawaan' => '#0043CE'],
        'status-peringatan' => ['grup' => 'status', 'label' => 'Peringatan, latar', 'jenis' => 'warna', 'bawaan' => '#FCF4D6'],
        'status-peringatan-foreground' => ['grup' => 'status', 'label' => 'Peringatan, teks', 'jenis' => 'warna', 'bawaan' => '#5C4300'],
        'status-tolak' => ['grup' => 'status', 'label' => 'Ditolak dan TMS, latar', 'jenis' => 'warna', 'bawaan' => '#FFD7D9'],
        'status-tolak-foreground' => ['grup' => 'status', 'label' => 'Ditolak dan TMS, teks', 'jenis' => 'warna', 'bawaan' => '#A2191F'],
        'status-ms' => ['grup' => 'status', 'label' => 'MS, latar', 'jenis' => 'warna', 'bawaan' => '#DEFBE6'],
        'status-ms-foreground' => ['grup' => 'status', 'label' => 'MS, teks', 'jenis' => 'warna', 'bawaan' => '#0E6027'],

        'font-sans' => ['grup' => 'tipografi', 'label' => 'Keluarga huruf', 'jenis' => 'font', 'bawaan' => 'inter'],
        'text-xs' => ['grup' => 'tipografi', 'label' => 'Info kecil (text-xs)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 12, 'max' => 16, 'bawaan' => 12],
        'text-sm' => ['grup' => 'tipografi', 'label' => 'Isi dan tabel (text-sm)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 12, 'max' => 18, 'bawaan' => 14],
        'text-base' => ['grup' => 'tipografi', 'label' => 'Judul seksi (text-base)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 14, 'max' => 20, 'bawaan' => 16],
        'text-2xl' => ['grup' => 'tipografi', 'label' => 'Judul halaman (text-2xl)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 18, 'max' => 36, 'bawaan' => 24],
        'text-3xl' => ['grup' => 'tipografi', 'label' => 'Angka ringkasan (text-3xl)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 20, 'max' => 44, 'bawaan' => 30],

        'spacing' => ['grup' => 'jarak', 'label' => 'Satuan dasar jarak', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 2, 'max' => 8, 'bawaan' => 4],

        'radius' => ['grup' => 'radius', 'label' => 'Input dan tombol (--radius)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 0, 'max' => 12, 'bawaan' => 4],
        'radius-kartu' => ['grup' => 'radius', 'label' => 'Kartu, tabel, dialog', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 0, 'max' => 16, 'bawaan' => 8],

        'shadow-dialog' => ['grup' => 'bayangan', 'label' => 'Dialog', 'jenis' => 'bayangan', 'bawaan' => 'minimal'],
        'shadow-menu' => ['grup' => 'bayangan', 'label' => 'Daftar melayang (isian cari)', 'jenis' => 'bayangan', 'bawaan' => 'minimal'],
        'shadow-kartu' => ['grup' => 'bayangan', 'label' => 'Kartu dan tabel', 'jenis' => 'bayangan', 'bawaan' => 'minimal'],
    ];

    /** Baris tabel tag status di DESIGN.md: kunci token dan status yang memakainya. */
    private const STATUS_DESIGN = [
        'draft' => 'Draft',
        'proses' => 'Diajukan ke TP-I, Diteruskan ke Pusat, Menunggu penetapan',
        'peringatan' => 'Peringatan (bukan status)',
        'tolak' => 'Ditolak, Tidak memenuhi syarat',
        'ms' => 'Memenuhi syarat, Disetujui',
    ];

    private string $pathCss;

    private string $pathDesign;

    public function __construct(?string $pathCss = null, ?string $pathDesign = null)
    {
        $this->pathCss = $pathCss ?? resource_path('css/app.css');
        $this->pathDesign = $pathDesign ?? base_path('docs/DESIGN.md');
    }

    /** Nilai form saat ini, dibaca dari app.css. Token yang tidak ada atau tidak dikenali memakai bawaan. */
    public function nilai(): array
    {
        $css = $this->bacaCss();
        $hasil = [];

        foreach (self::DEFINISI as $kunci => $def) {
            $hasil[$kunci] = isset($css[$kunci]) ? $this->keForm($def, $css[$kunci]) : $def['bawaan'];
        }

        return $hasil;
    }

    public function bawaan(): array
    {
        return array_map(fn ($def) => $def['bawaan'], self::DEFINISI);
    }

    /** Aturan validasi untuk SimpanTemaRequest. */
    public static function aturanValidasi(): array
    {
        $aturan = [];

        foreach (self::DEFINISI as $kunci => $def) {
            $aturan[$kunci] = match ($def['jenis']) {
                'warna' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'ukuran' => ['required', 'integer', "between:{$def['min']},{$def['max']}"],
                'font' => ['required', 'string', 'in:'.implode(',', array_keys(self::FONT))],
                'bayangan' => ['required', 'string', 'in:'.implode(',', array_keys(self::BAYANGAN))],
            };
        }

        return $aturan;
    }

    /**
     * Menulis nilai form ke app.css lalu menyamakan DESIGN.md.
     * Mengembalikan daftar bagian DESIGN.md yang polanya tidak ditemukan (tidak ikut diperbarui).
     */
    public function simpan(array $nilaiForm): array
    {
        $nilaiForm = array_replace($this->nilai(), array_intersect_key($nilaiForm, self::DEFINISI));
        $nilaiCss = [];

        foreach (self::DEFINISI as $kunci => $def) {
            $nilaiCss[$kunci] = $this->keCss($def, $nilaiForm[$kunci]);
            // Hex disamakan menjadi huruf kapital agar app.css dan DESIGN.md menulis nilai yang sama.
            if ($def['jenis'] === 'warna') {
                $nilaiForm[$kunci] = $nilaiCss[$kunci];
            }
        }

        // Keduanya dihitung dulu, baru ditulis, supaya kegagalan pola tidak meninggalkan satu berkas setengah jadi.
        $cssBaru = $this->tulisTheme($this->baca($this->pathCss), $nilaiCss);
        [$designBaru, $hilang] = $this->perbaruiDesign($this->baca($this->pathDesign), $nilaiForm, $nilaiCss);

        file_put_contents($this->pathCss, $cssBaru, LOCK_EX);
        file_put_contents($this->pathDesign, $designBaru, LOCK_EX);

        return $hilang;
    }

    /**
     * Isi <style> untuk lingkungan lokal: semua token terdaftar dari app.css sebagai :root tanpa @layer,
     * sehingga menimpa nilai hasil build dan perubahan langsung terlihat tanpa npm run build.
     */
    public function cssRuntime(): string
    {
        $baris = [];

        foreach ($this->bacaCss() as $kunci => $nilai) {
            // Nilai berasal dari berkas lokal, tetapi tetap disaring agar tidak bisa keluar dari tag <style>.
            if (isset(self::DEFINISI[$kunci]) && ! preg_match('/[<>{}]/', $nilai)) {
                $baris[] = "--{$kunci}: {$nilai};";
            }
        }

        return $baris ? ':root{'.implode('', $baris).'}' : '';
    }

    /**
     * Pasangan warna yang diperiksa kontrasnya, sama dengan tabel kontras di DESIGN.md bagian 2.
     * Teks dan latar berupa kunci token.
     */
    public static function pasanganKontras(): array
    {
        $pasangan = [
            ['label' => 'Foreground di atas background', 'teks' => 'foreground', 'latar' => 'background', 'batas' => 4.5],
            ['label' => 'Foreground di atas card', 'teks' => 'foreground', 'latar' => 'card', 'batas' => 4.5],
            ['label' => 'Muted foreground di atas card', 'teks' => 'muted-foreground', 'latar' => 'card', 'batas' => 4.5],
            ['label' => 'Muted foreground di atas background', 'teks' => 'muted-foreground', 'latar' => 'background', 'batas' => 4.5],
            ['label' => 'Primary foreground di atas primary (tombol utama)', 'teks' => 'primary-foreground', 'latar' => 'primary', 'batas' => 4.5],
            ['label' => 'Primary di atas card (tautan)', 'teks' => 'primary', 'latar' => 'card', 'batas' => 4.5],
            ['label' => 'Accent foreground di atas accent (menu aktif)', 'teks' => 'sidebar-accent-foreground', 'latar' => 'sidebar-accent', 'batas' => 4.5],
            ['label' => 'Destructive di atas card (tombol tolak, galat)', 'teks' => 'destructive', 'latar' => 'card', 'batas' => 4.5],
            ['label' => 'Input di atas card (batas isian)', 'teks' => 'input', 'latar' => 'card', 'batas' => 3.0],
        ];

        foreach (self::STATUS_DESIGN as $kode => $nama) {
            $pasangan[] = ['label' => 'Tag '.explode(',', $nama)[0], 'teks' => "status-{$kode}-foreground", 'latar' => "status-{$kode}", 'batas' => 4.5];
        }

        return $pasangan;
    }

    /** Rasio kontras WCAG 2.x antara dua warna hex. */
    public static function rasioKontras(string $a, string $b): float
    {
        $la = self::luminans($a);
        $lb = self::luminans($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** Rasio dengan satu desimal dan koma, seperti penulisan di DESIGN.md. */
    public static function formatRasio(float $rasio): string
    {
        return number_format(round($rasio, 1), 1, ',', '');
    }

    // ---------------------------------------------------------------------------------------------

    private static function luminans(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $kanal = array_map(function ($i) use ($hex) {
            $c = hexdec(substr($hex, $i, 2)) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, [0, 2, 4]);

        return 0.2126 * $kanal[0] + 0.7152 * $kanal[1] + 0.0722 * $kanal[2];
    }

    private function baca(string $path): string
    {
        $isi = @file_get_contents($path);

        if ($isi === false) {
            throw new RuntimeException("Berkas {$path} tidak dapat dibaca.");
        }

        return $isi;
    }

    /**
     * Pasangan nama token => nilai css dari seluruh app.css (blok :root dan @theme).
     * Komentar dibuang dulu. Bila satu nama ditulis dua kali, yang pertama dipakai.
     */
    private function bacaCss(): array
    {
        $css = preg_replace('#/\*.*?\*/#s', '', $this->baca($this->pathCss));

        preg_match_all('/(?<![\w-])--([a-z0-9-]+)\s*:\s*([^;{}]+);/i', $css, $cocok, PREG_SET_ORDER);

        $hasil = [];
        foreach ($cocok as [, $nama, $nilai]) {
            $hasil[$nama] ??= trim($nilai);
        }

        return $hasil;
    }

    /** Mengganti nilai setiap token terdaftar. Setiap token harus tertulis tepat satu kali di app.css. */
    private function tulisTheme(string $css, array $nilaiCss): string
    {
        foreach ($nilaiCss as $kunci => $nilai) {
            // Tanpa huruf atau tanda hubung sebelum "--", agar --radius tidak mengenai --color-radius,
            // dan titik dua langsung setelah nama, agar --primary tidak mengenai --primary-foreground.
            $pola = '/(?<![\w-])(--'.preg_quote($kunci, '/').'\s*:\s*)[^;{}]+;/';
            $jumlah = preg_match_all($pola, $css);

            if ($jumlah !== 1) {
                throw new RuntimeException("Token --{$kunci} harus tertulis tepat satu kali di app.css, ditemukan {$jumlah}.");
            }

            $css = preg_replace_callback($pola, fn ($m) => $m[1].$nilai.';', $css, 1);
        }

        return $css;
    }

    private function keCss(array $def, mixed $nilai): string
    {
        return match ($def['jenis']) {
            'warna' => strtoupper($nilai),
            'ukuran' => $def['satuan'] === 'rem'
                ? rtrim(rtrim(number_format(((int) $nilai) / 16, 4, '.', ''), '0'), '.').'rem'
                : ((int) $nilai).'px',
            'font' => self::FONT[$nilai]['css'],
            'bayangan' => self::BAYANGAN[$nilai]['css'],
        };
    }

    private function keForm(array $def, string $css): mixed
    {
        switch ($def['jenis']) {
            case 'warna':
                return preg_match('/^#[0-9A-Fa-f]{6}$/', $css) ? strtoupper($css) : $def['bawaan'];

            case 'ukuran':
                if (! preg_match('/^([0-9.]+)(rem|px)$/', $css, $m)) {
                    return $def['bawaan'];
                }

                return (int) round($m[2] === 'rem' ? (float) $m[1] * 16 : (float) $m[1]);

            default:
                $daftar = $def['jenis'] === 'font' ? self::FONT : self::BAYANGAN;
                $normal = fn (string $s) => preg_replace('/\s+/', ' ', str_replace('"', "'", trim($s)));
                foreach ($daftar as $kunci => $pilihan) {
                    if ($normal($pilihan['css']) === $normal($css)) {
                        return $kunci;
                    }
                }

                return $def['bawaan'];
        }
    }

    /**
     * Menulis ulang bagian token di DESIGN.md (di antara penanda tema:mulai dan tema:selesai).
     * Bila penanda tidak ditemukan, simpanan tetap berjalan dan bagian itu dilaporkan ke pengguna.
     */
    private function perbaruiDesign(string $md, array $form, array $css): array
    {
        $md = preg_replace_callback('/<!-- tema:mulai -->.*?<!-- tema:selesai -->/s', fn () => $this->blokToken($form, $css), $md, 1, $jumlah);

        return [$md, $jumlah === 0 ? ['bagian token (penanda tema:mulai)'] : []];
    }

    private function blokToken(array $form, array $css): string
    {
        $k = fn (string $teks, string $latar) => self::formatRasio(self::rasioKontras($form[$teks], $form[$latar]));
        $baris = [
            '<!-- tema:mulai -->',
            '<!-- Bagian ini ditulis ulang oleh Theme Guide (/theme-guide). Ubah nilainya lewat halaman itu atau app.css, bukan di sini. -->',
            '',
            '| Token | Nilai | Pemakaian |',
            '|---|---|---|',
        ];

        foreach (self::DEFINISI as $kunci => $def) {
            if (in_array($def['grup'], ['warna', 'sidebar'], true)) {
                $baris[] = "| `--{$kunci}` | `{$form[$kunci]}` | {$def['pakai']} |";
            }
        }

        array_push($baris, '', 'Warna tag status. Latar tint, teks gelap, sudut 2 px, selalu bertulisan.', '',
            '| Status | Token | Latar | Teks | Kontras |', '|---|---|---|---|---|');

        foreach (self::STATUS_DESIGN as $kode => $nama) {
            $baris[] = "| {$nama} | `--status-{$kode}` | `{$form["status-{$kode}"]}` | `{$form["status-{$kode}-foreground"]}` | "
                .$k("status-{$kode}-foreground", "status-{$kode}").' |';
        }

        array_push($baris, '', 'Kontras (WCAG: teks butuh 4,5 atau lebih, batas kontrol 3 atau lebih):', '',
            '| Pasangan | Rasio | Batas | Hasil |', '|---|---|---|---|');

        foreach (self::pasanganKontras() as $p) {
            $rasio = self::rasioKontras($form[$p['teks']], $form[$p['latar']]);
            $baris[] = "| {$p['label']} | ".self::formatRasio($rasio).' | '.self::formatRasio($p['batas']).' | '
                .(round($rasio, 1) >= $p['batas'] ? 'Lolos' : 'Kurang').' |';
        }

        $tingkat = fn (string $kunci) => strtolower(self::BAYANGAN[$form[$kunci]]['label']);

        array_push($baris, '',
            '- Keluarga huruf: '.self::FONT[$form['font-sans']]['label'].' (`'.$css['font-sans'].'`).',
            "- Skala huruf: {$form['text-xs']} (info kecil), {$form['text-sm']} (isi dan tabel), {$form['text-base']} (judul seksi), {$form['text-2xl']} (judul halaman), {$form['text-3xl']} (angka ringkasan).",
            "- Satuan dasar jarak {$form['spacing']} px.",
            "- `--radius` {$form['radius']} px untuk input dan tombol. `--radius-kartu` {$form['radius-kartu']} px untuk kartu, tabel, dialog, dan pesan hasil. Tag status 2 px.",
            '- Bayangan: dialog memakai `--shadow-dialog` tingkat '.$tingkat('shadow-dialog')
                .', daftar melayang memakai `--shadow-menu` tingkat '.$tingkat('shadow-menu')
                .', kartu dan tabel memakai `--shadow-kartu` tingkat '.$tingkat('shadow-kartu').'.',
            '<!-- tema:selesai -->',
        );

        return implode("\n", $baris);
    }
}
