{{--
    Theme Guide: alat pengembang lokal untuk mengubah token tampilan (di luar PRD).
    Kiri: isian token per grup. Kanan: pemeriksaan kontras dan pratinjau komponen asli.
    Setiap perubahan langsung dipasang ke :root lewat JavaScript (resources/js/app.js, data-theme-guide)
    lalu disimpan otomatis ke app.css dan DESIGN.md. Tanpa JavaScript, tombol "Simpan sekarang" tetap bekerja.
    Variabel: $nilai, $bawaan (nilai form per token, lihat App\Support\TemaToken).
--}}
@php
    use App\Support\TemaToken;

    $definisi = collect(TemaToken::DEFINISI);
    $kelasIsian = 'h-11 md:h-10 rounded-control border bg-surface px-3 text-base md:text-sm text-ink';
    $nilaiHex = fn (string $kunci) => str_starts_with($kunci, '#') ? $kunci : $nilai[$kunci];
@endphp

<x-layouts.app judul="Theme Guide">
    <x-page-header judul="Theme Guide"
                   keterangan="Ubah token tampilan SISDAVET. Perubahan langsung terlihat di halaman ini dan tersimpan otomatis ke resources/css/app.css dan docs/DESIGN.md.">
        <x-slot:aksi>
            <x-button varian="sekunder" data-buka-dialog="dialog-bawaan">Kembalikan ke bawaan</x-button>
        </x-slot:aksi>
    </x-page-header>

    <div class="mb-6 rounded-card border border-info-teks/30 bg-info-latar px-4 py-3 text-sm text-info-teks">
        Alat pengembang, hanya ada saat <span class="angka-tetap">APP_ENV=local</span> dan tidak tertaut di menu.
        Halaman lain di komputer ini memakai token baru setelah dimuat ulang. Jalankan <span class="angka-tetap">npm run build</span> sebelum deploy.
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-card border border-bahaya-teks/30 bg-bahaya-latar px-4 py-3 text-sm text-bahaya-teks">
            <p class="font-semibold">Tema belum tersimpan. Periksa isian berikut:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $galat)
                    <li>{{ $galat }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        {{-- Isian token --}}
        <form method="POST" action="{{ route('theme-guide.update') }}" data-theme-guide novalidate class="min-w-0 space-y-6">
            @csrf

            @foreach (TemaToken::GRUP as $grup => $judulGrup)
                <section aria-labelledby="grup-{{ $grup }}" class="rounded-card border border-line bg-surface">
                    <h2 id="grup-{{ $grup }}" class="border-b border-line px-4 py-3 text-base font-semibold">{{ $judulGrup }}</h2>

                    <div class="divide-y divide-line">
                        @foreach ($definisi->where('grup', $grup) as $kunci => $def)
                            @php
                                $isi = old($kunci, $nilai[$kunci]);
                                $galat = $errors->first($kunci);
                                $berubah = (string) $nilai[$kunci] !== (string) $bawaan[$kunci];
                            @endphp

                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-4 py-3">
                                <div class="min-w-0">
                                    <label for="token-{{ $kunci }}" class="block text-sm font-semibold">{{ $def['label'] }}</label>
                                    @isset($def['pakai'])
                                        <p class="text-xs text-muted">{{ $def['pakai'] }}</p>
                                    @endisset
                                    <p class="flex flex-wrap items-center gap-x-2 text-xs text-muted">
                                        <span class="angka-tetap break-all">--{{ $kunci }}</span>
                                        <span data-penanda-berubah="{{ $kunci }}" @class(['font-semibold text-brand-900', 'hidden' => ! $berubah])>Diubah dari bawaan</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    @switch($def['jenis'])
                                        @case('warna')
                                            {{-- Pemilih warna tanpa name: hanya bantuan visual, yang dikirim isian hex di sebelahnya. --}}
                                            <input type="color" value="{{ preg_match('/^#[0-9A-Fa-f]{6}$/', $isi) ? strtolower($isi) : '#000000' }}"
                                                   data-pemilih-warna="{{ $kunci }}" aria-label="Pilih warna {{ $def['label'] }}" hidden
                                                   class="h-11 w-12 shrink-0 rounded-control border border-line-strong bg-surface p-1 md:h-10">
                                            <input id="token-{{ $kunci }}" name="{{ $kunci }}" type="text" value="{{ $isi }}"
                                                   data-token="{{ $kunci }}" data-jenis="warna" data-bawaan="{{ $bawaan[$kunci] }}"
                                                   required maxlength="7" pattern="#[0-9A-Fa-f]{6}" spellcheck="false" autocomplete="off"
                                                   @if ($galat) aria-invalid="true" aria-describedby="galat-{{ $kunci }}" @endif
                                                   class="angka-tetap w-28 {{ $kelasIsian }} {{ $galat ? 'border-danger' : 'border-line-strong' }}">
                                            @break

                                        @case('ukuran')
                                            <input id="token-{{ $kunci }}" name="{{ $kunci }}" type="number" value="{{ $isi }}"
                                                   min="{{ $def['min'] }}" max="{{ $def['max'] }}" step="1" required inputmode="numeric"
                                                   data-token="{{ $kunci }}" data-jenis="ukuran" data-satuan="{{ $def['satuan'] }}" data-bawaan="{{ $bawaan[$kunci] }}"
                                                   aria-describedby="rentang-{{ $kunci }}{{ $galat ? " galat-{$kunci}" : '' }}"
                                                   @if ($galat) aria-invalid="true" @endif
                                                   class="w-20 {{ $kelasIsian }} {{ $galat ? 'border-danger' : 'border-line-strong' }}">
                                            <span id="rentang-{{ $kunci }}" class="w-24 text-xs text-muted">px ({{ $def['min'] }} sampai {{ $def['max'] }})</span>
                                            @break

                                        @default
                                            @php $pilihan = $def['jenis'] === 'font' ? TemaToken::FONT : TemaToken::BAYANGAN; @endphp
                                            <select id="token-{{ $kunci }}" name="{{ $kunci }}" required
                                                    data-token="{{ $kunci }}" data-jenis="pilihan" data-bawaan="{{ $bawaan[$kunci] }}"
                                                    @if ($galat) aria-invalid="true" aria-describedby="galat-{{ $kunci }}" @endif
                                                    class="w-44 {{ $kelasIsian }} {{ $galat ? 'border-danger' : 'border-line-strong' }}">
                                                @foreach ($pilihan as $kodePilihan => $p)
                                                    <option value="{{ $kodePilihan }}" data-css="{{ $p['css'] }}" @selected($isi === $kodePilihan)>{{ $p['label'] }}</option>
                                                @endforeach
                                            </select>
                                    @endswitch
                                </div>

                                @if ($galat)
                                    <p id="galat-{{ $kunci }}" class="col-span-2 flex items-start gap-1.5 text-sm text-bahaya-teks">
                                        <x-ikon nama="galat" class="mt-0.5 size-4" /><span>{{ $galat }}</span>
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="flex flex-wrap items-center gap-4">
                <x-button type="submit">Simpan sekarang</x-button>
                <p data-status-tema role="status" aria-live="polite" class="text-sm text-muted">
                    Setiap perubahan disimpan otomatis.
                </p>
            </div>
        </form>

        {{-- Kontras dan pratinjau. Elemen di sini memakai komponen dan kelas yang sama dengan halaman lain. --}}
        <div class="min-w-0 space-y-6 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:self-start lg:overflow-y-auto">
            <section aria-labelledby="judul-kontras" class="rounded-card border border-line bg-surface">
                <div class="border-b border-line px-4 py-3">
                    <h2 id="judul-kontras" class="text-base font-semibold">Pemeriksaan kontras</h2>
                    <p class="mt-0.5 text-xs text-muted">WCAG: teks butuh 4,5 atau lebih, batas kontrol 3 atau lebih. Angka ini juga ditulis ke DESIGN.md bagian 2.</p>
                </div>
                <ul class="divide-y divide-line">
                    @foreach (TemaToken::pasanganKontras() as $p)
                        @php
                            $rasio = TemaToken::rasioKontras($nilaiHex($p['teks']), $nilaiHex($p['latar']));
                            $lolos = round($rasio, 1) >= $p['batas'];
                            $varTeks = str_starts_with($p['teks'], '#') ? $p['teks'] : "var(--{$p['teks']})";
                        @endphp
                        <li class="flex items-center gap-3 px-4 py-2" data-kontras data-teks="{{ $p['teks'] }}" data-latar="{{ $p['latar'] }}" data-batas="{{ $p['batas'] }}">
                            <span aria-hidden="true" class="inline-flex h-8 w-10 shrink-0 items-center justify-center rounded-control border border-line text-sm font-semibold"
                                  style="color: {{ $varTeks }}; background-color: var(--{{ $p['latar'] }})">Aa</span>
                            <span class="min-w-0 flex-1 text-sm">{{ $p['label'] }}</span>
                            <span class="angka-tetap w-10 text-right text-sm" data-rasio>{{ TemaToken::formatRasio($rasio) }}</span>
                            <span data-hasil @class([
                                'inline-flex w-20 justify-center rounded-control px-2 py-0.5 text-xs font-semibold',
                                'bg-berhasil-latar text-berhasil-teks' => $lolos,
                                'bg-bahaya-latar text-bahaya-teks' => ! $lolos,
                            ])>{{ $lolos ? 'Lolos' : 'Kurang' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="judul-pratinjau" class="rounded-card border border-line bg-surface">
                <h2 id="judul-pratinjau" class="border-b border-line px-4 py-3 text-base font-semibold">Pratinjau komponen</h2>

                <div class="space-y-6 p-4">
                    <div>
                        <h3 class="text-sm font-semibold text-muted">Tipografi</h3>
                        <div class="mt-2 space-y-1">
                            <p class="text-3xl font-semibold tabular-nums text-brand-900">1.234</p>
                            <p class="text-2xl font-semibold">Judul halaman</p>
                            <p class="text-xl font-semibold">Judul kartu</p>
                            <p class="text-base">Isi teks memakai ukuran dasar dengan tinggi baris 1,5.</p>
                            <p class="text-sm">Teks tabel dan form padat.</p>
                            <p class="text-xs text-muted">Keterangan dan teks bantu.</p>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-muted">Tombol</h3>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <x-button>Simpan sebagai draft</x-button>
                            <x-button varian="sekunder">Batal</x-button>
                            <x-button varian="bahaya">Tolak berkas</x-button>
                            <x-button varian="tautan">Lihat detail</x-button>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-muted">Isian</h3>
                        <div class="mt-2 grid gap-x-4 sm:grid-cols-2">
                            <x-field label="Nama lengkap" name="contoh_nama" id="contoh-nama" wajib bantuan="Sesuai KTP." nilai="Veteran Contoh 01" />
                            <x-field label="Jenis kelamin" name="contoh_jk" id="contoh-jk">
                                <select id="contoh-jk" class="w-full {{ $kelasIsian }} border-line-strong">
                                    <option>Laki-laki</option>
                                    <option>Perempuan</option>
                                </select>
                            </x-field>
                        </div>
                        <p class="mt-1 flex items-start gap-1.5 text-sm text-bahaya-teks">
                            <x-ikon nama="galat" class="mt-0.5 size-4" /><span>Contoh pesan galat di bawah isian.</span>
                        </p>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-muted">Lencana status</h3>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <x-status-badge label="Draft" nada="netral" />
                            <x-status-badge label="Diajukan ke TP-I" nada="info" />
                            <x-status-badge label="Dikembalikan" nada="peringatan" />
                            <x-status-badge label="Ditolak" nada="bahaya" />
                            <x-status-badge label="Diteruskan ke Pusat" nada="indigo" />
                            <x-status-badge label="Menunggu penetapan" nada="teal" />
                            <x-status-badge label="Memenuhi syarat" nada="berhasil" />
                            <x-status-badge label="Tidak memenuhi syarat" nada="slate" />
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-muted">Tabel</h3>
                        <div class="mt-2">
                            <x-table keterangan="Contoh tabel">
                                <thead>
                                    <tr><th scope="col">Nama</th><th scope="col">Satuan</th><th scope="col">Status</th></tr>
                                </thead>
                                <tbody>
                                    <tr><td>Veteran Contoh 01</td><td>TP-II Contoh</td><td><x-status-badge label="Draft" nada="netral" /></td></tr>
                                    <tr><td>Veteran Contoh 02</td><td>TP-II Contoh</td><td><x-status-badge label="Memenuhi syarat" nada="berhasil" /></td></tr>
                                </tbody>
                            </x-table>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-muted">Pesan hasil</h3>
                        {{-- Tampilan sama dengan x-flash. Komponen itu membaca session, jadi di sini ditulis sebagai contoh statis. --}}
                        <div class="mt-2 flex items-start gap-3 rounded-card border border-berhasil-teks/30 bg-berhasil-latar px-4 py-3 text-berhasil-teks">
                            <x-ikon nama="berhasil" class="mt-0.5" />
                            <p class="flex-1 text-sm font-semibold">Data cavet tersimpan sebagai draft.</p>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-muted">Jarak, sudut, bayangan</h3>
                        <ul class="mt-2 space-y-1.5" aria-label="Skala jarak">
                            @foreach ([1 => 'w-1', 2 => 'w-2', 3 => 'w-3', 4 => 'w-4', 6 => 'w-6', 8 => 'w-8', 12 => 'w-12'] as $kali => $kelasLebar)
                                <li class="flex items-center gap-3 text-xs text-muted">
                                    <span class="angka-tetap w-16" data-skala-jarak="{{ $kali }}">{{ $kali * $nilai['spacing'] }} px</span>
                                    <span class="h-3 {{ $kelasLebar }} bg-brand-900" aria-hidden="true"></span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-4 flex flex-wrap gap-4">
                            <div class="flex h-16 w-28 items-center justify-center rounded-control border border-line-strong text-xs text-muted">Sudut kontrol</div>
                            <div class="flex h-16 w-28 items-center justify-center rounded-card border border-line text-xs text-muted">Sudut kartu</div>
                            <div class="flex h-16 w-28 items-center justify-center rounded-control border border-line-strong bg-surface text-xs text-muted shadow-(--shadow-menu)">Daftar melayang</div>
                            <div class="flex h-16 w-28 items-center justify-center rounded-card border border-line bg-surface text-xs text-muted shadow-(--shadow-dialog)">Dialog</div>
                        </div>
                        <div class="mt-4">
                            <x-button varian="sekunder" data-buka-dialog="dialog-contoh">Buka contoh dialog</x-button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <x-dialog id="dialog-contoh" judul="Contoh dialog">
        <p class="text-sm">Dialog memakai sudut kartu dan bayangan <span class="angka-tetap">--shadow-dialog</span>. Tombol di bawah tidak melakukan apa pun.</p>
        <x-slot:kaki>
            <x-button varian="sekunder" data-tutup-dialog>Tutup</x-button>
            <x-button data-tutup-dialog>Mengerti</x-button>
        </x-slot:kaki>
    </x-dialog>

    <x-dialog id="dialog-bawaan" judul="Kembalikan semua token ke bawaan?">
        <p class="text-sm">
            Semua token di <span class="angka-tetap">app.css</span> dan angka di <span class="angka-tetap">DESIGN.md</span>
            kembali ke nilai awal SISDAVET. Perubahan yang sudah tersimpan akan ditimpa.
        </p>
        <x-slot:kaki>
            <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
            <form method="POST" action="{{ route('theme-guide.bawaan') }}" data-kirim-sekali>
                @csrf
                <x-button type="submit" varian="bahaya" data-teks-proses="Mengembalikan...">Kembalikan ke bawaan</x-button>
            </form>
        </x-slot:kaki>
    </x-dialog>
</x-layouts.app>
