{{-- Halaman galat sederhana tanpa istilah teknis (DESIGN.md bagian 6, Umpan balik). --}}
@props(['judul', 'kode'])

<x-layouts.tamu :judul="$judul">
    <div class="w-full max-w-lg rounded-card border border-line bg-surface p-6">
        <p class="text-sm text-muted">Kode {{ $kode }}</p>
        <h1 class="mt-1 text-2xl font-semibold">{{ $judul }}</h1>
        <div class="mt-2 space-y-2 text-sm">{{ $slot }}</div>
        <div class="mt-6">
            <x-button varian="sekunder" :href="url('/dashboard')">Kembali ke dashboard</x-button>
        </div>
    </div>
</x-layouts.tamu>
