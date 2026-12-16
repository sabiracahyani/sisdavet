{{--
    Ringkasan angka (DESIGN.md bagian 6, Dashboard): satu baris kartu putih terpisah, masing-masing berisi
    label, angka 30 px, dan keterangan di bawah angka. Gaya kartu dari utilitas "kartu" (app.css),
    sama dengan kartu lain; tanpa ikon dan tanpa warna latar.
    Item dengan "href" menjadi tautan untuk memfilter; seluruh kartu bisa diklik lewat ::after.
    Prop item: [['label' => ..., 'nilai' => int, 'keterangan' => ?string, 'href' => ?string]].
--}}
@props(['item', 'judul'])

@php
    // Enam kartu dibagi tiga kolom di layar sedang, jumlah lain dibagi dua, agar tidak ada kartu menyendiri.
    $kolomSedang = count($item) % 3 === 0 ? 'md:grid-cols-3' : 'md:grid-cols-2';
@endphp

<dl aria-label="{{ $judul }}"
    {{ $attributes->merge(['class' => "grid grid-cols-2 gap-4 $kolomSedang xl:grid-flow-col xl:auto-cols-fr xl:grid-cols-none"]) }}>
    @foreach ($item as $i)
        @php $bertaut = isset($i['href']); @endphp
        <div @class([
            'kartu relative flex flex-col p-4',
            // Fokus papan ketik ditandai pada seluruh kartu, bukan hanya pada teks label.
            'transition-colors duration-150 hover:border-input has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-ring' => $bertaut,
        ])>
            {{-- Di satu baris (xl) kartu sempit dan sebagian label terlipat; tinggi dua baris membuat angka sejajar. --}}
            <dt class="text-sm font-medium text-foreground xl:min-h-[2lh]">
                @if ($bertaut)
                    <a href="{{ $i['href'] }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $i['label'] }}</a>
                @else
                    {{ $i['label'] }}
                @endif
            </dt>
            <dd class="mt-2 text-3xl leading-tight font-semibold tabular-nums">{{ number_format($i['nilai'], 0, ',', '.') }}</dd>
            @if (! empty($i['keterangan']))
                <dd class="mt-auto pt-3 text-xs text-muted-foreground">{{ $i['keterangan'] }}</dd>
            @endif
        </div>
    @endforeach
</dl>
