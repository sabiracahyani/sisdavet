{{-- Kerangka halaman sebelum masuk dan halaman galat. Pita marun yang sama dengan header aplikasi. --}}
@props(['judul'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }} | SISDAVET</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-tema-lokal />
</head>
<body class="flex min-h-screen flex-col bg-bg font-sans text-ink antialiased">
    <header class="pada-gelap flex h-14 items-center bg-brand-900 px-4 text-white">
        <p class="font-semibold">
            <span class="hidden sm:inline">Sistem Informasi Terpusat Data Veteran</span>
            <span class="sm:hidden">SISDAVET</span>
        </p>
    </header>

    <main id="konten" class="flex flex-1 items-start justify-center px-4 py-12 md:py-16">
        {{ $slot }}
    </main>

    <footer class="border-t border-line px-4 py-4 text-xs text-muted">
        Sistem Informasi Terpusat Data Veteran.
        @unless (app()->environment('production'))
            Lingkungan {{ app()->environment() }}: seluruh data contoh bersifat fiktif.
        @endunless
    </footer>
</body>
</html>
