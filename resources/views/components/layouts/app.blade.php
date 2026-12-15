{{--
    Kerangka halaman setelah masuk (DESIGN.md bagian 5).
    Tanpa header bar: sidebar putih 240 px menempel di kiri, berisi nama sistem, menu bergrup per peran,
    lalu akun dan tombol Keluar di bawah. Konten maksimal 1280 px dengan padding 24 px.
    Di bawah 1024 px sidebar menjadi laci yang dibuka tombol Menu pada bilah tipis di atas.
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
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>{{ $judul }} | SISDAVET</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-tema-lokal />
</head>
<body class="min-h-screen bg-background font-sans text-foreground antialiased">
    <a href="#konten"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-card focus:px-4 focus:py-2 focus:text-primary">
        Lewati ke konten
    </a>

    {{-- Bilah tipis hanya di layar sempit, satu-satunya jalan membuka menu. --}}
    <div class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-border bg-card px-4 lg:hidden">
        <button type="button" id="tombol-menu" aria-controls="sidebar" aria-expanded="false"
                class="inline-flex h-11 items-center gap-2 rounded-md px-2 text-sm font-medium hover:bg-muted">
            <x-ikon nama="menu" /> Menu
        </button>
        <a href="{{ route('dashboard') }}" class="font-semibold">SISDAVET</a>
    </div>

    <div class="flex">
        <div id="latar-sidebar" hidden class="fixed inset-0 z-30 bg-foreground/40 lg:hidden"></div>

        <nav id="sidebar" aria-label="Menu utama"
             class="fixed inset-y-0 left-0 z-40 flex w-[240px] flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground transition-transform duration-150
                    max-lg:invisible max-lg:-translate-x-full data-terbuka:visible data-terbuka:translate-x-0
                    lg:sticky lg:top-0 lg:h-screen lg:shrink-0">
            <div class="flex min-h-16 items-center gap-3 border-b border-sidebar-border px-4 py-3">
                <x-logo />
                <a href="{{ route('dashboard') }}" class="min-w-0 leading-tight">
                    <span class="block text-sm font-semibold">SISDAVET</span>
                    <span class="block text-xs text-muted-foreground">Sistem Informasi Terpusat Data Veteran</span>
                </a>
                <button type="button" data-tutup-sidebar
                        class="ml-auto inline-flex h-11 items-center rounded-md px-2 text-sm text-muted-foreground hover:bg-muted hover:text-foreground lg:hidden">
                    <x-ikon nama="tutup" class="size-4" /><span class="sr-only">Tutup menu</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-3 py-2">
                @foreach ($menu as $grup => $daftar)
                    <div class="py-2">
                        <p class="px-3 pb-1 text-xs font-medium text-muted-foreground">{{ $grup }}</p>
                        <ul class="space-y-0.5">
                            @foreach ($daftar as $item)
                                @php $aktif = request()->routeIs($item['aktif']); @endphp
                                <li>
                                    <a href="{{ route($item['rute']) }}" @if ($aktif) aria-current="page" @endif
                                       class="flex h-11 items-center gap-3 rounded-md px-3 text-sm lg:h-9
                                              {{ $aktif ? 'bg-sidebar-accent font-medium text-sidebar-accent-foreground' : 'text-sidebar-foreground hover:bg-muted' }}">
                                        <x-ikon :nama="$item['ikon']" class="size-4 shrink-0" />
                                        {{ $item['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            {{-- Akun yang sedang masuk dan tombol Keluar. --}}
            <div class="border-t border-sidebar-border p-4">
                <p class="truncate text-sm font-medium">{{ $pengguna->nama }}</p>
                <p class="text-xs text-muted-foreground">{{ $labelPeran }}, {{ $pengguna->satuan->nama }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <x-button varian="sekunder" type="submit" class="w-full">
                        <x-ikon nama="keluar" class="size-4" /> Keluar
                    </x-button>
                </form>
            </div>
        </nav>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <main id="konten" tabindex="-1" class="flex-1">
                <div class="mx-auto max-w-[1280px] p-4 md:p-6">
                    <x-flash />
                    {{ $slot }}
                </div>
            </main>

            <footer class="border-t border-border px-4 py-4 text-xs text-muted-foreground md:px-6">
                Sistem Informasi Terpusat Data Veteran.
                @unless (app()->environment('production'))
                    Lingkungan {{ app()->environment() }}: seluruh data contoh bersifat fiktif.
                @endunless
            </footer>
        </div>
    </div>
</body>
</html>
