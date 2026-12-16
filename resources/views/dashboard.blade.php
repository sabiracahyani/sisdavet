{{--
    Dashboard (FR-001, FR-016). Semua angka dihitung DashboardService dari basis data.
    Peta dan tabel memakai angka yang sama. Klik provinsi berupa tautan biasa (?provinsi=id), tanpa JavaScript.
--}}
@use('App\Services\DashboardService')
@use('App\Support\PetaProvinsi')
@php
    $labelJenis = DashboardService::LABEL_JENIS;
    $pilihanFilter = ['semua' => 'Semua', 'hidup' => 'Hidup', 'meninggal' => 'Meninggal'];
    $keteranganFilter = ['semua' => 'hidup dan meninggal', 'hidup' => 'yang masih hidup', 'meninggal' => 'yang sudah meninggal'];
    // Untuk kalimat "belum ada", agar tidak terbaca sebagai veteran yang hidup sekaligus meninggal.
    $frasaBelumAda = ['semua' => 'veteran', 'hidup' => 'veteran yang masih hidup', 'meninggal' => 'veteran yang sudah meninggal'];

    // Ditambahkan ke kalimat keterangan bila filter tahun KEP aktif (FR-016, versi 1.3).
    $frasaTahun = $tahun ? ' dengan KEP tahun '.$tahun : '';

    // Tautan dashboard dengan filter saat ini dipertahankan.
    $tautan = fn (array $ubah = []) => route('dashboard', array_filter(
        array_merge(['status' => $filter === 'semua' ? null : $filter, 'tahun' => $tahun, 'provinsi' => $terpilih?->id], $ubah),
        fn ($nilai) => $nilai !== null,
    ));

    $pusat = $satuanCakupan === null;
    $dalamCakupan = $provinsi->where('dalamCakupan', true);
    $berisi = $dalamCakupan->where('jumlah', '>', 0)->sortBy([['jumlah', 'desc'], ['nama', 'asc']])->values();
    $nolDalamCakupan = $dalamCakupan->where('jumlah', 0)->count();

    // Provinsi terpilih digambar terakhir agar garis tepinya tidak tertutup provinsi tetangga.
    $urutanPeta = $provinsi->filter(fn ($p) => $p->bentuk !== null)
        ->sortBy(fn ($p) => $terpilih && $p->id === $terpilih->id ? 1 : 0);
@endphp

<x-layouts.app judul="Dashboard">
    <x-page-header judul="Dashboard"
                   :keterangan="$pengguna->kodePeran()->label().', '.$pengguna->satuan->nama" />

    {{-- Filter hidup atau meninggal dan tahun KEP berlaku untuk ubin, peta, tabel, dan rincian (FR-016). --}}
    <div class="mb-4 flex flex-wrap items-center gap-x-8 gap-y-3">
    <nav aria-label="Filter status hidup veteran" class="flex flex-wrap items-center gap-3">
        <span class="text-sm font-semibold">Tampilkan veteran</span>
        {{-- Tanpa padding: tab terpilih mengisi wadah sampai garis. Cincin fokus digambar di dalam tab karena wadah memotong isi yang keluar. --}}
        <div class="inline-flex h-11 overflow-hidden rounded-md border border-input bg-card md:h-9">
            @foreach ($pilihanFilter as $kunci => $label)
                <a href="{{ $tautan(['status' => $kunci === 'semua' ? null : $kunci]) }}"
                   @if ($filter === $kunci) aria-current="true" @endif
                   class="inline-flex h-full items-center px-4 text-sm font-semibold transition-colors duration-150 focus-visible:-outline-offset-4
                          {{ $filter === $kunci ? 'bg-primary text-primary-foreground focus-visible:outline-primary-foreground' : 'text-primary hover:bg-accent' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </nav>

    {{-- Tanpa JavaScript: pilih tahun lalu Terapkan. Filter status dan provinsi terpilih ikut dibawa. --}}
    <form method="get" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-3" aria-label="Filter tahun KEP">
        @if ($filter !== 'semua')
            <input type="hidden" name="status" value="{{ $filter }}">
        @endif
        @if ($terpilih)
            <input type="hidden" name="provinsi" value="{{ $terpilih->id }}">
        @endif
        <label for="tahun" class="text-sm font-semibold">Tahun KEP</label>
        <select id="tahun" name="tahun"
                class="h-11 md:h-9 px-3 rounded-md border border-input bg-card text-sm text-foreground">
            <option value="">Semua tahun</option>
            @foreach ($pilihanTahun as $t)
                <option value="{{ $t }}" @selected($tahun === $t)>{{ $t }}</option>
            @endforeach
        </select>
        <x-button varian="sekunder" type="submit">Terapkan</x-button>
        @if ($tahun)
            <x-button varian="tautan" :href="$tautan(['tahun' => null])">Semua tahun</x-button>
        @endif
    </form>
    </div>

    {{-- Ubin ringkasan: total, enam kelompok jenis veteran (BR-19), dan veteran yang menunggu KEP (FR-016). --}}
    <section aria-labelledby="judul-ubin" class="mb-4">
        <h2 id="judul-ubin" class="sr-only">Ringkasan veteran {{ $keteranganFilter[$filter] }}{{ $frasaTahun }}</h2>
        @php
            // Angka menjadi tautan ke Data veteran dengan filter jenis dan status yang sama.
            // Daftar veteran tidak punya filter tahun KEP, jadi tautan hanya dipasang bila filter tahun tidak aktif,
            // agar jumlah baris di daftar selalu sama dengan angka yang diklik.
            $keDaftar = fn (?string $jenis) => $tahun ? null : route('veteran.index', array_filter([
                'jenis' => $jenis,
                'status' => $filter === 'semua' ? null : $filter,
            ]));
            $itemRingkasan = [['label' => 'Total veteran', 'keterangan' => 'Semua jenis veteran', 'nilai' => $total, 'href' => $keDaftar(null)]];
            foreach ($jenis as $j) {
                $itemRingkasan[] = ['label' => $labelJenis[$j->kode], 'keterangan' => $j->nama, 'nilai' => $ringkasan[$j->kode], 'href' => $keDaftar($j->kode)];
            }
            // Tidak bergantung filter tahun, karena veteran ini belum punya tahun KEP.
            $itemRingkasan[] = [
                'label' => 'Menunggu KEP',
                'keterangan' => 'Sudah ber-NPV, KEP belum dicatat',
                'nilai' => $menungguKep,
                'href' => route('veteran.index', array_filter(['kep' => 'menunggu', 'status' => $filter === 'semua' ? null : $filter])),
            ];
        @endphp
        <x-ringkasan judul="Ringkasan veteran" :item="$itemRingkasan" />
        <p class="mt-2 text-xs text-muted-foreground">
            Veteran {{ $keteranganFilter[$filter] }}{{ $frasaTahun }} {{ $pusat ? 'di seluruh Indonesia' : 'dari satuan dalam cakupan Anda' }}.
            Provinsi dihitung dari domisili veteran, bukan lokasi satuan pendaftar.
            @unless ($tahun)
                Pilih angka untuk membuka daftar veterannya.
            @endunless
        </p>
    </section>

    {{-- Peta sebaran dan rincian provinsi terpilih. --}}
    <section aria-labelledby="judul-peta" class="mb-4 kartu">
        <div class="grid lg:grid-cols-3">
            <div class="p-4 lg:col-span-2">
                <h2 id="judul-peta" class="text-base font-semibold">Sebaran veteran per provinsi</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Pilih provinsi pada peta atau tabel untuk melihat rincian per jenis veteran.
                    @unless ($pusat)
                        Provinsi berwarna abu-abu berada di luar cakupan satuan Anda.
                    @endunless
                </p>

                <svg viewBox="{{ $petaViewBox }}" class="mt-4 h-auto w-full
                     [&_a:hover_path]:stroke-foreground [&_a:hover_path]:stroke-[1.5px]
                     [&_a:focus-visible]:outline-none [&_a:focus-visible_path]:stroke-foreground [&_a:focus-visible_path]:stroke-[3px]"
                     role="group" aria-label="Peta sebaran veteran per provinsi. Angka yang sama tersedia pada tabel di bawah.">
                    @foreach ($urutanPeta as $p)
                        @php($aktif = $terpilih && $p->id === $terpilih->id)
                        @if ($p->dalamCakupan)
                            <a href="{{ $tautan(['provinsi' => $p->id]) }}#rincian"
                               aria-label="{{ $p->nama }}, {{ $p->jumlah }} veteran"
                               @if ($aktif) aria-current="true" @endif>
                                <path d="{{ $p->bentuk }}" fill="{{ PetaProvinsi::warna($p->jumlah, $ambang) }}"
                                      class="{{ $aktif ? 'stroke-foreground' : 'stroke-muted-foreground' }}" stroke-width="{{ $aktif ? 2 : 0.6 }}"
                                      vector-effect="non-scaling-stroke"><title>{{ $p->nama }}: {{ $p->jumlah }} veteran</title></path>
                            </a>
                        @else
                            <path d="{{ $p->bentuk }}" fill="{{ PetaProvinsi::WARNA_DI_LUAR_CAKUPAN }}"
                                  class="stroke-border" stroke-width="0.6" vector-effect="non-scaling-stroke"
                                  aria-hidden="true"><title>{{ $p->nama }}: di luar cakupan</title></path>
                        @endif
                    @endforeach
                </svg>

                {{-- Legenda kelas warna. Batas kelas dihitung dari jumlah tertinggi dalam cakupan. --}}
                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs" aria-label="Legenda jumlah veteran">
                    <span class="font-semibold">Jumlah veteran</span>
                    @foreach ($legenda as $kelas)
                        <span class="inline-flex items-center gap-2">
                            <span class="size-4 rounded-[2px] border border-input" style="background-color: {{ $kelas['warna'] }}"></span>
                            {{ $kelas['label'] }}
                        </span>
                    @endforeach
                    @unless ($pusat)
                        <span class="inline-flex items-center gap-2">
                            <span class="size-4 rounded-[2px] border border-border" style="background-color: {{ PetaProvinsi::WARNA_DI_LUAR_CAKUPAN }}"></span>
                            Di luar cakupan
                        </span>
                    @endunless
                </div>
                <p class="mt-3 text-xs text-muted-foreground">
                    Batas provinsi: Deny Herianto, Indonesia GeoJSON 38 Provinces,
                    <a href="https://creativecommons.org/licenses/by/4.0/" class="underline underline-offset-2" rel="license noopener">CC BY 4.0</a>,
                    disederhanakan. Bukan batas wilayah resmi.
                </p>
            </div>

            <div id="rincian" class="scroll-mt-6 border-t border-border p-4 lg:border-t-0 lg:border-l">
                @if ($terpilih === null)
                    <h3 class="text-base font-semibold">Rincian provinsi</h3>
                    <p class="mt-2 text-sm">Belum ada provinsi yang dipilih.</p>
                    <p class="mt-1 text-sm text-muted-foreground">Pilih provinsi pada peta atau nama provinsi pada tabel peringkat.</p>
                @elseif (! $terpilih->dalamCakupan)
                    <h3 class="text-base font-semibold">{{ $terpilih->nama }}</h3>
                    <p class="mt-2 text-sm">Provinsi ini di luar cakupan satuan Anda, jadi angkanya tidak ditampilkan.</p>
                @else
                    <h3 class="text-base font-semibold">{{ $terpilih->nama }}</h3>
                    <p class="mt-1 text-sm text-muted-foreground">Veteran {{ $keteranganFilter[$filter] }}{{ $frasaTahun }} berdomisili di provinsi ini.</p>
                    <dl class="mt-4 divide-y divide-border text-sm">
                        @foreach ($jenis as $j)
                            <div class="flex items-baseline justify-between gap-4 py-2">
                                <dt>{{ $labelJenis[$j->kode] }}</dt>
                                <dd class="font-semibold tabular-nums">{{ $terpilih->perJenis[$j->kode] }}</dd>
                            </div>
                        @endforeach
                        <div class="flex items-baseline justify-between gap-4 py-2">
                            <dt class="font-semibold">Jumlah</dt>
                            <dd class="text-base font-semibold text-primary tabular-nums">{{ $terpilih->jumlah }}</dd>
                        </div>
                    </dl>
                    <p class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-sm">
                        @foreach ($pilihanFilter as $kunci => $label)
                            @continue($kunci === $filter)
                            <x-button varian="tautan" :href="$tautan(['status' => $kunci === 'semua' ? null : $kunci]).'#rincian'">
                                Lihat {{ strtolower($label) }}
                            </x-button>
                        @endforeach
                        <x-button varian="tautan" :href="$tautan(['provinsi' => null])">Tutup rincian</x-button>
                    </p>
                @endif
            </div>
        </div>
    </section>

    {{-- Tabel peringkat: angka yang sama dengan peta, sebagai alternatif yang bisa dibaca (DESIGN.md). --}}
    <section aria-labelledby="judul-peringkat" class="mb-6">
        <h2 id="judul-peringkat" class="mb-3 text-base font-semibold">Peringkat provinsi</h2>

        @if ($berisi->isEmpty())
            <div class="kartu p-4">
                <p class="font-semibold">Belum ada {{ $frasaBelumAda[$filter] }}{{ $frasaTahun }} dalam cakupan Anda.</p>
                <p class="mt-1 text-sm text-muted-foreground">Data veteran terbit saat Admin Pusat menetapkan cavet Memenuhi syarat.</p>
            </div>
        @else
            <x-table :aksi="false" keterangan="Peringkat provinsi menurut jumlah veteran {{ $keteranganFilter[$filter] }}{{ $frasaTahun }}">
                <thead>
                    <tr>
                        <th scope="col" class="w-12">No</th>
                        <th scope="col">Provinsi domisili</th>
                        @foreach ($jenis as $j)
                            <th scope="col" class="text-right">{{ $labelJenis[$j->kode] }}</th>
                        @endforeach
                        <th scope="col" class="text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($berisi as $p)
                        <tr @class(['bg-accent' => $terpilih && $p->id === $terpilih->id])>
                            <td class="tabular-nums text-muted-foreground">{{ $loop->iteration }}</td>
                            <td>
                                <x-button varian="tautan" :href="$tautan(['provinsi' => $p->id]).'#rincian'"
                                          :aria-current="$terpilih && $p->id === $terpilih->id ? 'true' : null">
                                    {{ $p->nama }}
                                </x-button>
                            </td>
                            @foreach ($jenis as $j)
                                <td class="text-right tabular-nums">{{ $p->perJenis[$j->kode] }}</td>
                            @endforeach
                            <td class="text-right font-semibold tabular-nums">{{ $p->jumlah }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            @if ($nolDalamCakupan > 0)
                <p class="mt-2 text-xs text-muted-foreground">{{ $nolDalamCakupan }} provinsi lain dalam cakupan Anda belum memiliki {{ $frasaBelumAda[$filter] }}{{ $frasaTahun }}.</p>
            @endif
        @endif
    </section>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Statistik cavet dalam cakupan. Tidak dipengaruhi filter hidup atau meninggal. --}}
        <section aria-labelledby="judul-cavet" class="kartu p-4 lg:col-span-2">
            <h2 id="judul-cavet" class="text-base font-semibold">Cavet menurut status</h2>
            <p class="mt-1 text-sm text-muted-foreground">Seluruh cavet dalam cakupan Anda, tidak termasuk draft yang sudah dihapus.</p>
            <dl class="mt-4 grid gap-x-6 sm:grid-cols-2">
                @foreach ($cavetPerStatus as $status)
                    <div class="flex items-baseline justify-between gap-4 border-b border-border py-2 text-sm">
                        <dt>{{ $status->label }}</dt>
                        <dd class="font-semibold tabular-nums">{{ $status->jumlah }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- Cakupan data adalah informasi nyata dari hierarki satuan (FR-002). --}}
        <section aria-labelledby="judul-cakupan" class="kartu p-4">
            <h2 id="judul-cakupan" class="text-base font-semibold">Cakupan data Anda</h2>

            @if ($pusat)
                <p class="mt-2 text-sm">Seluruh satuan di Indonesia.</p>
            @elseif ($satuanCakupan->isEmpty())
                <p class="mt-2 text-sm">Belum ada TP-II yang berinduk ke {{ $pengguna->satuan->nama }}.</p>
                <p class="mt-1 text-sm text-muted-foreground">Data cavet akan tampil setelah TP-II didaftarkan di bawah satuan ini.</p>
            @else
                <p class="mt-2 text-sm text-muted-foreground">
                    {{ $satuanCakupan->count() === 1 ? 'Data satuan berikut:' : 'Data dari '.$satuanCakupan->count().' satuan berikut:' }}
                </p>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($satuanCakupan as $satuan)
                        <li>{{ $satuan->nama }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
