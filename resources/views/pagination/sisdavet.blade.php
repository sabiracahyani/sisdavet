{{--
    Penomoran halaman sesuai DESIGN.md bagian 6: "Menampilkan 1 sampai 15 dari N data",
    lalu tautan Sebelumnya dan Berikutnya. Dipakai lewat $paginator->links('pagination.sisdavet').
--}}
<nav aria-label="Penomoran halaman" class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
    <p class="text-muted-foreground">
        Menampilkan {{ $paginator->firstItem() ?? 0 }} sampai {{ $paginator->lastItem() ?? 0 }} dari {{ number_format($paginator->total(), 0, ',', '.') }} data
    </p>

    @if ($paginator->hasPages())
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-11 md:h-9 items-center rounded-md border border-border px-3 text-muted-foreground" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="inline-flex h-11 md:h-9 items-center rounded-md border border-input bg-card px-3 text-primary hover:bg-accent">Sebelumnya</a>
            @endif

            <span class="px-2 text-muted-foreground">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="inline-flex h-11 md:h-9 items-center rounded-md border border-input bg-card px-3 text-primary hover:bg-accent">Berikutnya</a>
            @else
                <span class="inline-flex h-11 md:h-9 items-center rounded-md border border-border px-3 text-muted-foreground" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    @endif
</nav>
