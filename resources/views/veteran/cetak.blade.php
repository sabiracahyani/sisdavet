{{--
    Halaman cetak data veteran (FR-015). Seluruh baris pada filter yang aktif, tanpa penomoran halaman.
    Dialog cetak terbuka otomatis. PDF didapat lewat pilihan "Simpan sebagai PDF" di dialog cetak browser.
    Variabel: $kolom, $baris (LazyCollection), $pengguna, $cakupan, $keteranganFilter, $filter.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>Data veteran {{ now()->format('Ymd-His') }} | SISDAVET</title>
    @vite(['resources/css/app.css'])
    <x-tema-lokal />
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        /* Latar abu-abu aplikasi dipasang di elemen html. Halaman cetak memakai putih. */
        html { background-color: #fff; }
        @media print {
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-card font-sans text-foreground antialiased">
    <div class="mx-auto max-w-6xl p-6 print:max-w-none print:p-0">
        <div class="mb-6 flex flex-wrap items-center gap-3 print:hidden">
            <x-button type="button" onclick="window.print()">Cetak / Simpan PDF</x-button>
            <x-button varian="tautan" :href="route('veteran.index', $filter->parameter())">Kembali ke data veteran</x-button>
            <p class="w-full text-sm text-muted-foreground">Untuk berkas PDF, pilih tujuan "Simpan sebagai PDF" pada dialog cetak.</p>
        </div>

        <header class="mb-4 border-b-2 border-primary pb-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-primary">Sistem Informasi Terpusat Data Veteran</p>
            <h1 class="mt-1 text-2xl font-semibold">Data veteran</h1>
            <dl class="mt-2 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
                <dt class="text-muted-foreground">Cakupan</dt>
                <dd>{{ $cakupan }}</dd>
                <dt class="text-muted-foreground">Filter</dt>
                <dd>{{ $keteranganFilter ? implode(', ', $keteranganFilter) : 'Tanpa filter' }}</dd>
                <dt class="text-muted-foreground">Dicetak</dt>
                <dd>{{ now()->translatedFormat('j F Y, H.i') }} oleh {{ $pengguna->nama }}</dd>
            </dl>
        </header>

        @php $jumlah = 0; @endphp
        <table class="w-full border-collapse text-left text-xs [&_td]:border [&_td]:border-border [&_td]:px-2 [&_td]:py-1.5 [&_th]:border [&_th]:border-border [&_th]:bg-background [&_th]:px-2 [&_th]:py-1.5 [&_th]:font-semibold">
            <caption class="sr-only">Data veteran sesuai filter</caption>
            <thead>
                <tr>
                    @foreach ($kolom as $judul)
                        <th scope="col">{{ $judul }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $b)
                    @php $jumlah++; @endphp
                    <tr>
                        <td class="tabular-nums">{{ $b[0] }}</td>
                        <td>{{ $b[1] }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $b[2] }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $b[3] }}</td>
                        <td>{{ $b[4] }}</td>
                        <td>{{ $b[5] }}</td>
                        <td>{{ $b[6] }}</td>
                        <td>{{ $b[7] }}</td>
                        <td>{{ $b[8] }}{{ $b[9] !== '' ? ' ('.$b[9].')' : '' }}</td>
                    </tr>
                @endforeach
                @if ($jumlah === 0)
                    <tr><td colspan="{{ count($kolom) }}">Tidak ada veteran pada filter yang dipilih.</td></tr>
                @endif
            </tbody>
        </table>
        <p class="mt-3 text-sm">Jumlah: {{ number_format($jumlah, 0, ',', '.') }} veteran.</p>
    </div>

    {{-- Dialog cetak dibuka setelah halaman dan gaya selesai dimuat. --}}
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
