{{--
    Penomoran halaman sesuai DESIGN.md bagian 6: "Menampilkan 1 sampai 15 dari N data",
    lalu tautan Sebelumnya dan Berikutnya. Dipakai lewat $paginator->links('pagination.sisdavet').
--}}
<nav aria-label="Penomoran halaman" class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
    <p class="text-muted">
        Menampilkan {{ $paginator->firstItem() ?? 0 }} sampai {{ $paginator->lastItem() ?? 0 }} dari {{ number_format($paginator->total(), 0, ',', '.') }} data
    </p>

    @if ($paginator->hasPages())
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-11 md:h-10 items-center rounded-control border border-line px-3 text-muted" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="inline-flex h-11 md:h-10 items-center rounded-control border border-line-strong bg-surface px-3 text-brand-900 hover:bg-brand-50">Sebelumnya</a>
            @endif

            <span class="px-2 text-muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="inline-flex h-11 md:h-10 items-center rounded-control border border-line-strong bg-surface px-3 text-brand-900 hover:bg-brand-50">Berikutnya</a>
            @else
                <span class="inline-flex h-11 md:h-10 items-center rounded-control border border-line px-3 text-muted" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    @endif
</nav>
