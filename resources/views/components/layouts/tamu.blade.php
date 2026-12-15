{{-- Kerangka halaman sebelum masuk dan halaman galat: konten di tengah layar, tanpa header bar. --}}
@props(['judul'])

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
<body class="flex min-h-screen flex-col bg-background font-sans text-foreground antialiased">
    <main id="konten" class="flex flex-1 items-center justify-center px-4 py-12">
        {{ $slot }}
    </main>

    <footer class="px-4 py-4 text-center text-xs text-muted-foreground">
        Sistem Informasi Terpusat Data Veteran.
        @unless (app()->environment('production'))
            Lingkungan {{ app()->environment() }}: seluruh data contoh bersifat fiktif.
        @endunless
    </footer>
</body>
</html>
