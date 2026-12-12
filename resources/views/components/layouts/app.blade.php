{{--
    Kerangka halaman setelah masuk (DESIGN.md bagian 5).
    Header marun 56 px, sidebar 248 px berisi menu per peran, konten maksimal 1280 px.
    Di bawah 1024 px sidebar menjadi laci yang dibuka tombol Menu.
--}}
@props(['judul'])

@php
    $pengguna = auth()->user();
    $menu = \App\Support\MenuNavigasi::untuk($pengguna);
    $labelPeran = $pengguna->kodePeran()->label();
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }} | SISDAVET</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-tema-lokal />
</head>
<body class="min-h-screen bg-bg font-sans text-ink antialiased">
    <a href="#konten"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-surface focus:px-4 focus:py-2 focus:text-brand-900">
        Lewati ke konten
    </a>

    <header class="pada-gelap sticky top-0 z-20 flex h-14 items-center gap-3 bg-brand-900 px-4 text-white">
        <button type="button" id="tombol-menu" aria-controls="sidebar" aria-expanded="false"
                class="inline-flex h-11 items-center gap-2 rounded-control px-2 text-sm font-semibold hover:bg-brand-700 lg:hidden">
            <x-ikon nama="menu" /> Menu
        </button>

        <a href="{{ route('dashboard') }}" class="font-semibold">
            <span class="hidden sm:inline">Sistem Informasi Terpusat Data Veteran</span>
            <span class="sm:hidden">SISDAVET</span>
        </a>

        <div class="ml-auto flex items-center gap-4">
            <div class="hidden text-right text-sm leading-tight md:block">
                <p class="font-semibold">{{ $pengguna->nama }}</p>
                <p class="text-brand-100">{{ $labelPeran }}, {{ $pengguna->satuan->nama }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="inline-flex h-11 items-center gap-2 rounded-control border border-white/70 px-3 text-sm font-semibold hover:bg-brand-700 md:h-10">
                    <x-ikon nama="keluar" class="size-4" /> Keluar
                </button>
            </form>
        </div>
    </header>

    <div class="flex">
        <div id="latar-sidebar" hidden class="fixed inset-0 z-30 bg-ink/40 lg:hidden"></div>

        <nav id="sidebar" aria-label="Menu utama"
             class="fixed inset-y-0 left-0 z-40 w-[248px] overflow-y-auto border-r border-line bg-surface transition-transform duration-150
                    max-lg:invisible max-lg:-translate-x-full data-terbuka:visible data-terbuka:translate-x-0
                    lg:sticky lg:top-14 lg:bottom-auto lg:h-[calc(100vh-3.5rem)] lg:shrink-0">
            <div class="flex items-center justify-between border-b border-line px-4 py-3 lg:hidden">
                <div class="text-sm leading-tight">
                    <p class="font-semibold">{{ $pengguna->nama }}</p>
                    <p class="text-muted">{{ $labelPeran }}, {{ $pengguna->satuan->nama }}</p>
                </div>
                <button type="button" data-tutup-sidebar
                        class="inline-flex h-11 items-center gap-1.5 rounded-control px-2 text-sm text-muted hover:bg-bg hover:text-ink">
                    <x-ikon nama="tutup" class="size-4" /> Tutup
                </button>
            </div>

            @foreach ($menu as $grup => $daftar)
                <div class="px-3 py-4">
                    <p class="px-3 pb-2 text-xs font-semibold text-muted">{{ $grup }}</p>
                    <ul class="space-y-1">
                        @foreach ($daftar as $item)
                            @php $aktif = request()->routeIs($item['aktif']); @endphp
                            <li>
                                {{-- Garis kiri 3 px menandai halaman yang sedang dibuka, bukan hiasan. --}}
                                <a href="{{ route($item['rute']) }}" @if ($aktif) aria-current="page" @endif
                                   class="flex h-11 items-center gap-3 rounded-r-control border-l-[3px] px-3 text-sm
                                          {{ $aktif ? 'border-brand-900 bg-brand-50 font-semibold text-brand-900' : 'border-transparent text-ink hover:bg-bg active:bg-brand-50' }}">
                                    <x-ikon :nama="$item['ikon']" />
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <main id="konten" tabindex="-1" class="min-w-0 flex-1">
            <div class="mx-auto max-w-[1280px] p-4 md:p-6">
                <x-flash />
                {{ $slot }}
            </div>
        </main>
    </div>

    <footer class="border-t border-line px-4 py-4 text-xs text-muted md:px-6 lg:ml-[248px]">
        Sistem Informasi Terpusat Data Veteran.
        @unless (app()->environment('production'))
            Lingkungan {{ app()->environment() }}: seluruh data contoh bersifat fiktif.
        @endunless
    </footer>
</body>
</html>
