<?php

namespace App\Support;

use RuntimeException;

/**
 * Token tampilan untuk halaman Theme Guide (alat pengembang lokal, di luar PRD).
 *
 * Sumber kebenaran tetap blok @theme di resources/css/app.css. Kelas ini membaca nilainya,
 * menulis nilai baru hanya untuk token yang terdaftar di DEFINISI, lalu menyamakan angka
 * yang tertulis di docs/DESIGN.md (tabel warna, kontras, skala huruf, jarak, sudut, bayangan,
 * dan blok token di antara penanda tema:mulai dan tema:selesai).
 *
 * Nilai "form" adalah nilai yang dilihat pengguna: hex untuk warna, px bulat untuk ukuran,
 * dan kunci pilihan untuk font dan bayangan. Nilai "css" adalah yang tertulis di app.css.
 */
class TemaToken
{
    public const GRUP = [
        'warna' => 'Warna utama',
        'status' => 'Warna lencana status',
        'tipografi' => 'Tipografi',
        'jarak' => 'Jarak',
        'radius' => 'Sudut membulat',
        'bayangan' => 'Bayangan',
    ];

    /** Pilihan font. Hanya Public Sans yang dipasang lewat npm, sisanya font bawaan sistem. */
    public const FONT = [
        'public-sans' => ['label' => 'Public Sans (bawaan)', 'css' => "'Public Sans Variable', system-ui, sans-serif"],
        'sistem' => ['label' => 'Font sistem', 'css' => 'system-ui, sans-serif'],
        'arial' => ['label' => 'Arial', 'css' => 'Arial, Helvetica, sans-serif'],
    ];

    /** Tingkat bayangan. Nilainya sama dengan bayangan sm, md, dan lg bawaan Tailwind. */
    public const BAYANGAN = [
        'tanpa' => ['label' => 'Tanpa', 'css' => 'none'],
        'tipis' => ['label' => 'Tipis', 'css' => '0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1)'],
        'sedang' => ['label' => 'Sedang', 'css' => '0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1)'],
        'tebal' => ['label' => 'Tebal', 'css' => '0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)'],
    ];

    /**
     * Daftar token yang boleh diubah, berurutan seperti di halaman.
     * Kunci = nama variabel CSS tanpa "--". Bawaan dalam nilai form.
     */
    public const DEFINISI = [
        'color-brand-900' => ['grup' => 'warna', 'label' => 'Brand 900', 'pakai' => 'Header, tombol utama, tautan penting', 'jenis' => 'warna', 'bawaan' => '#660B05'],
        'color-brand-700' => ['grup' => 'warna', 'label' => 'Brand 700', 'pakai' => 'Hover tombol utama', 'jenis' => 'warna', 'bawaan' => '#8C1A10'],
        'color-brand-100' => ['grup' => 'warna', 'label' => 'Brand 100', 'pakai' => 'Garis pilihan aktif, sorotan lembut', 'jenis' => 'warna', 'bawaan' => '#F7E4E1'],
        'color-brand-50' => ['grup' => 'warna', 'label' => 'Brand 50', 'pakai' => 'Latar menu aktif, baris terpilih', 'jenis' => 'warna', 'bawaan' => '#FCF3F1'],
        'color-ink' => ['grup' => 'warna', 'label' => 'Ink', 'pakai' => 'Teks utama', 'jenis' => 'warna', 'bawaan' => '#1E1A19'],
        'color-muted' => ['grup' => 'warna', 'label' => 'Muted', 'pakai' => 'Teks pendukung, label sekunder', 'jenis' => 'warna', 'bawaan' => '#5C5350'],
        'color-line' => ['grup' => 'warna', 'label' => 'Line', 'pakai' => 'Garis tabel dan pemisah', 'jenis' => 'warna', 'bawaan' => '#DDD5D2'],
        'color-line-strong' => ['grup' => 'warna', 'label' => 'Line strong', 'pakai' => 'Batas input dan kontrol', 'jenis' => 'warna', 'bawaan' => '#8C817D'],
        'color-bg' => ['grup' => 'warna', 'label' => 'Bg', 'pakai' => 'Latar halaman', 'jenis' => 'warna', 'bawaan' => '#F7F4F3'],
        'color-surface' => ['grup' => 'warna', 'label' => 'Surface', 'pakai' => 'Kartu, tabel, form', 'jenis' => 'warna', 'bawaan' => '#FFFFFF'],
        'color-danger' => ['grup' => 'warna', 'label' => 'Danger', 'pakai' => 'Latar tombol bahaya', 'jenis' => 'warna', 'bawaan' => '#B3261E'],

        'color-netral-teks' => ['grup' => 'status', 'label' => 'Netral, teks', 'jenis' => 'warna', 'bawaan' => '#413A38'],
        'color-netral-latar' => ['grup' => 'status', 'label' => 'Netral, latar', 'jenis' => 'warna', 'bawaan' => '#ECE8E6'],
        'color-info-teks' => ['grup' => 'status', 'label' => 'Informasi, teks', 'jenis' => 'warna', 'bawaan' => '#1D4E89'],
        'color-info-latar' => ['grup' => 'status', 'label' => 'Informasi, latar', 'jenis' => 'warna', 'bawaan' => '#E6EEF7'],
        'color-peringatan-teks' => ['grup' => 'status', 'label' => 'Peringatan, teks', 'jenis' => 'warna', 'bawaan' => '#7A4A00'],
        'color-peringatan-latar' => ['grup' => 'status', 'label' => 'Peringatan, latar', 'jenis' => 'warna', 'bawaan' => '#FFF1D6'],
        'color-berhasil-teks' => ['grup' => 'status', 'label' => 'Berhasil, teks', 'jenis' => 'warna', 'bawaan' => '#1B6B3A'],
        'color-berhasil-latar' => ['grup' => 'status', 'label' => 'Berhasil, latar', 'jenis' => 'warna', 'bawaan' => '#E3F3E8'],
        'color-bahaya-teks' => ['grup' => 'status', 'label' => 'Bahaya, teks', 'jenis' => 'warna', 'bawaan' => '#A8231A'],
        'color-bahaya-latar' => ['grup' => 'status', 'label' => 'Bahaya, latar', 'jenis' => 'warna', 'bawaan' => '#FCE8E6'],
        'color-indigo-teks' => ['grup' => 'status', 'label' => 'Indigo, teks', 'jenis' => 'warna', 'bawaan' => '#3B3A8F'],
        'color-indigo-latar' => ['grup' => 'status', 'label' => 'Indigo, latar', 'jenis' => 'warna', 'bawaan' => '#ECECFA'],
        'color-teal-teks' => ['grup' => 'status', 'label' => 'Teal, teks', 'jenis' => 'warna', 'bawaan' => '#0F5F63'],
        'color-teal-latar' => ['grup' => 'status', 'label' => 'Teal, latar', 'jenis' => 'warna', 'bawaan' => '#DFF2F2'],
        'color-slate-teks' => ['grup' => 'status', 'label' => 'Slate, teks', 'jenis' => 'warna', 'bawaan' => '#3F4A55'],
        'color-slate-latar' => ['grup' => 'status', 'label' => 'Slate, latar', 'jenis' => 'warna', 'bawaan' => '#E8ECEF'],

        'font-sans' => ['grup' => 'tipografi', 'label' => 'Keluarga huruf', 'jenis' => 'font', 'bawaan' => 'public-sans'],
        'text-xs' => ['grup' => 'tipografi', 'label' => 'Keterangan (text-xs)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 10, 'max' => 16, 'bawaan' => 12],
        'text-sm' => ['grup' => 'tipografi', 'label' => 'Tabel, form padat (text-sm)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 12, 'max' => 18, 'bawaan' => 14],
        'text-base' => ['grup' => 'tipografi', 'label' => 'Isi (text-base)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 14, 'max' => 20, 'bawaan' => 16],
        'text-xl' => ['grup' => 'tipografi', 'label' => 'Judul kartu (text-xl)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 16, 'max' => 28, 'bawaan' => 20],
        'text-2xl' => ['grup' => 'tipografi', 'label' => 'Judul halaman (text-2xl)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 18, 'max' => 36, 'bawaan' => 24],
        'text-3xl' => ['grup' => 'tipografi', 'label' => 'Angka ringkasan (text-3xl)', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 20, 'max' => 44, 'bawaan' => 30],

        'spacing' => ['grup' => 'jarak', 'label' => 'Satuan dasar jarak', 'jenis' => 'ukuran', 'satuan' => 'rem', 'min' => 2, 'max' => 8, 'bawaan' => 4],

        'radius-control' => ['grup' => 'radius', 'label' => 'Kontrol (tombol, isian, lencana)', 'jenis' => 'ukuran', 'satuan' => 'px', 'min' => 0, 'max' => 16, 'bawaan' => 6],
        'radius-card' => ['grup' => 'radius', 'label' => 'Kartu, tabel, dialog', 'jenis' => 'ukuran', 'satuan' => 'px', 'min' => 0, 'max' => 16, 'bawaan' => 8],

        'shadow-dialog' => ['grup' => 'bayangan', 'label' => 'Dialog', 'jenis' => 'bayangan', 'bawaan' => 'tebal'],
        'shadow-menu' => ['grup' => 'bayangan', 'label' => 'Daftar melayang (isian cari)', 'jenis' => 'bayangan', 'bawaan' => 'sedang'],
    ];

    /** Nama baris tabel status di DESIGN.md bagian 2 dan kunci tokennya. */
    private const STATUS_DESIGN = [
        'Netral' => 'netral', 'Informasi' => 'info', 'Peringatan' => 'peringatan', 'Berhasil' => 'berhasil',
        'Bahaya' => 'bahaya', 'Indigo' => 'indigo', 'Teal' => 'teal', 'Slate' => 'slate',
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
     * Pasangan warna yang diperiksa kontrasnya, sama dengan yang dicatat di DESIGN.md bagian 2.
     * Teks berupa kunci token atau hex tetap (putih).
     */
    public static function pasanganKontras(): array
    {
        $pasangan = [
            ['label' => 'Ink di atas surface', 'teks' => 'color-ink', 'latar' => 'color-surface', 'batas' => 4.5],
            ['label' => 'Muted di atas surface', 'teks' => 'color-muted', 'latar' => 'color-surface', 'batas' => 4.5],
            ['label' => 'Muted di atas bg', 'teks' => 'color-muted', 'latar' => 'color-bg', 'batas' => 4.5],
            ['label' => 'Putih di atas brand 900', 'teks' => '#FFFFFF', 'latar' => 'color-brand-900', 'batas' => 4.5],
            ['label' => 'Putih di atas brand 700', 'teks' => '#FFFFFF', 'latar' => 'color-brand-700', 'batas' => 4.5],
            ['label' => 'Brand 900 di atas brand 50', 'teks' => 'color-brand-900', 'latar' => 'color-brand-50', 'batas' => 4.5],
            ['label' => 'Line strong di atas surface (batas kontrol)', 'teks' => 'color-line-strong', 'latar' => 'color-surface', 'batas' => 3.0],
            ['label' => 'Putih di atas danger', 'teks' => '#FFFFFF', 'latar' => 'color-danger', 'batas' => 4.5],
        ];

        foreach (self::STATUS_DESIGN as $nama => $kode) {
            $pasangan[] = ['label' => "Lencana {$nama}", 'teks' => "color-{$kode}-teks", 'latar' => "color-{$kode}-latar", 'batas' => 4.5];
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

    /** Mengambil isi blok @theme pertama: [posisi awal isi, panjang isi]. */
    private function lokasiTheme(string $css): array
    {
        if (! preg_match('/@theme\s*\{/', $css, $m, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException('Blok @theme tidak ditemukan di app.css.');
        }

        $awal = $m[0][1] + strlen($m[0][0]);
        // Blok @theme tidak berisi kurung kurawal lain, jadi kurung tutup pertama adalah akhir blok.
        $akhir = strpos($css, '}', $awal);

        if ($akhir === false) {
            throw new RuntimeException('Blok @theme di app.css tidak ditutup.');
        }

        return [$awal, $akhir - $awal];
    }

    /** Pasangan nama token => nilai css dari blok @theme. */
    private function bacaCss(): array
    {
        $css = $this->baca($this->pathCss);
        [$awal, $panjang] = $this->lokasiTheme($css);
        $blok = preg_replace('#/\*.*?\*/#s', '', substr($css, $awal, $panjang));

        preg_match_all('/--([a-z0-9-]+)\s*:\s*([^;]+);/i', $blok, $cocok, PREG_SET_ORDER);

        $hasil = [];
        foreach ($cocok as [, $nama, $nilai]) {
            $hasil[$nama] = trim($nilai);
        }

        return $hasil;
    }

    private function tulisTheme(string $css, array $nilaiCss): string
    {
        [$awal, $panjang] = $this->lokasiTheme($css);
        $blok = substr($css, $awal, $panjang);

        foreach ($nilaiCss as $kunci => $nilai) {
            // Titik dua langsung setelah nama, agar --color-line tidak mengenai --color-line-strong.
            $blok = preg_replace_callback(
                '/(--'.preg_quote($kunci, '/').'\s*:\s*)[^;]+;/',
                fn ($m) => $m[1].$nilai.';',
                $blok,
                1,
                $jumlah,
            );

            if ($jumlah !== 1) {
                throw new RuntimeException("Token --{$kunci} tidak ditemukan di blok @theme app.css.");
            }
        }

        return substr($css, 0, $awal).$blok.substr($css, $awal + $panjang);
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
     * Menyamakan angka di DESIGN.md dengan token. Setiap bagian dicari dengan pola sendiri.
     * Bagian yang tidak ditemukan tidak membatalkan simpanan, tetapi dilaporkan ke pengguna.
     */
    private function perbaruiDesign(string $md, array $form, array $css): array
    {
        $hilang = [];
        $k = fn (string $teks, string $latar) => self::formatRasio(self::rasioKontras(
            str_starts_with($teks, '#') ? $teks : $form[$teks],
            str_starts_with($latar, '#') ? $latar : $form[$latar],
        ));

        $ganti = function (string $pola, string $pengganti, string $nama) use (&$md, &$hilang) {
            $md = preg_replace_callback($pola, fn () => $pengganti, $md, -1, $jumlah);
            if ($jumlah === 0) {
                $hilang[] = $nama;
            }
        };

        // Bagian 2: tabel warna utama.
        foreach (['brand-900', 'brand-700', 'brand-100', 'brand-50', 'ink', 'muted', 'line', 'line-strong', 'bg', 'surface'] as $nama) {
            $md = preg_replace_callback(
                '/^(\| `--'.preg_quote($nama, '/').'` \| `)#[0-9A-Fa-f]{6}(` \|)/m',
                fn ($m) => $m[1].$form["color-{$nama}"].$m[2],
                $md, 1, $jumlah,
            );
            if ($jumlah === 0) {
                $hilang[] = "baris tabel warna --{$nama}";
            }
        }

        // Bagian 2: rasio kontras.
        $ganti('/^- `--ink` di atas surface [^\r\n]*$/m',
            '- `--ink` di atas surface '.$k('color-ink', 'color-surface').'. `--muted` di atas surface '
            .$k('color-muted', 'color-surface').' dan di atas bg '.$k('color-muted', 'color-bg').'.', 'kontras ink dan muted');
        $ganti('/^- Teks putih di atas `--brand-900` [^\r\n]*$/m',
            '- Teks putih di atas `--brand-900` '.$k('#FFFFFF', 'color-brand-900').'. Di atas `--brand-700` '
            .$k('#FFFFFF', 'color-brand-700').'.', 'kontras teks putih di atas brand');
        $ganti('/^- `--brand-900` di atas `--brand-50` [^\r\n]*$/m',
            '- `--brand-900` di atas `--brand-50` '.$k('color-brand-900', 'color-brand-50').'.', 'kontras brand-900 di atas brand-50');
        $ganti('/^- `--line-strong` di atas surface [^\r\n]*$/m',
            '- `--line-strong` di atas surface '.$k('color-line-strong', 'color-surface').'.', 'kontras line-strong');

        // Bagian 2: tabel warna status.
        foreach (self::STATUS_DESIGN as $nama => $kode) {
            $teks = $form["color-{$kode}-teks"];
            $latar = $form["color-{$kode}-latar"];
            $ganti('/^\| '.$nama.' \| `#[0-9A-Fa-f]{6}` \| `#[0-9A-Fa-f]{6}` \| [0-9]+,[0-9] \|/m',
                "| {$nama} | `{$teks}` | `{$latar}` | ".self::formatRasio(self::rasioKontras($teks, $latar)).' |',
                "baris tabel status {$nama}");
        }

        // Bagian 2 dan 6: tombol bahaya.
        $danger = $form['color-danger'];
        $ganti('/Tombol bahaya: latar `#[0-9A-Fa-f]{6}`, teks putih \(kontras [0-9]+,[0-9]\)\./',
            "Tombol bahaya: latar `{$danger}`, teks putih (kontras ".$k('#FFFFFF', 'color-danger').').', 'kalimat tombol bahaya bagian 2');
        $ganti('/Bahaya: latar `#[0-9A-Fa-f]{6}`/', "Bahaya: latar `{$danger}`", 'kalimat tombol bahaya bagian 6');

        // Bagian 3: keluarga huruf dan skala.
        $ganti('/^- Keluarga: [^\r\n]*$/m', match ($form['font-sans']) {
            'public-sans' => '- Keluarga: Public Sans (variabel, open source). Pasang lewat paket npm `@fontsource-variable/public-sans` supaya berjalan lokal tanpa CDN. Cadangan: `system-ui, sans-serif`.',
            'sistem' => '- Keluarga: font bawaan sistem operasi (`system-ui, sans-serif`), tanpa berkas font tambahan.',
            'arial' => '- Keluarga: Arial, cadangan `Helvetica, sans-serif`.',
        }, 'baris keluarga huruf');
        $ganti('/^- Skala: [^\r\n]*$/m',
            "- Skala: {$form['text-xs']} (keterangan), {$form['text-sm']} (tabel, form padat), {$form['text-base']} (isi), "
            ."{$form['text-xl']} (judul kartu), {$form['text-2xl']} (judul halaman), {$form['text-3xl']} (angka ringkasan dashboard).",
            'baris skala huruf');

        // Bagian 4: jarak, sudut, bayangan. Skala jarak = satuan dasar x 1, 2, 3, 4, 6, 8, 12.
        $s = (int) $form['spacing'];
        $ganti('/^- Satuan dasar [^\r\n]*$/m',
            "- Satuan dasar {$s} px. Skala jarak: ".implode(', ', array_map(fn ($x) => $x * $s, [1, 2, 3, 4, 6, 8, 12])).'.',
            'baris satuan jarak');
        $ganti('/^- Sudut membulat [^\r\n]*$/m',
            "- Sudut membulat {$form['radius-control']} px untuk kontrol dan {$form['radius-card']} px untuk kartu. Tidak ada sudut yang lebih besar.",
            'baris sudut membulat');
        $tingkat = fn (string $kunci) => strtolower(self::BAYANGAN[$form[$kunci]]['label']);
        $ganti('/^- Bayangan: [^\r\n]*$/m',
            '- Bayangan: dialog memakai `--shadow-dialog` tingkat '.$tingkat('shadow-dialog')
            .', daftar melayang memakai `--shadow-menu` tingkat '.$tingkat('shadow-menu').'.',
            'baris bayangan');

        // Bagian 9: blok token dibuat ulang seluruhnya di antara penanda.
        $ganti('/<!-- tema:mulai -->.*?<!-- tema:selesai -->/s', $this->blokToken($css), 'blok token bagian 9 (penanda tema:mulai)');

        return [$md, $hilang];
    }

    private function blokToken(array $css): string
    {
        $baris = ['<!-- tema:mulai -->', '```css', '/* resources/css/app.css */', '@import "tailwindcss";', '', '@theme {'];
        $grupSebelum = null;

        foreach (self::DEFINISI as $kunci => $def) {
            if ($grupSebelum !== null && $grupSebelum !== $def['grup']) {
                $baris[] = '';
            }
            $grupSebelum = $def['grup'];
            $baris[] = "  --{$kunci}: {$css[$kunci]};";
        }

        array_push($baris, '}', '```', '<!-- tema:selesai -->');

        return implode("\n", $baris);
    }
}
