{{--
    Hanya di lingkungan lokal: token dari app.css ditulis ulang sebagai :root tanpa @layer,
    sehingga simpanan Theme Guide langsung berlaku di semua halaman tanpa npm run build.
    Di produksi tidak menghasilkan apa pun; tampilan memakai CSS hasil build.
--}}
@if (app()->environment('local'))
    @php
        try {
            $temaRuntime = app(\App\Support\TemaToken::class)->cssRuntime();
        } catch (\Throwable) {
            $temaRuntime = '';
        }
    @endphp
    @if ($temaRuntime !== '')
        <style data-tema-lokal>{!! $temaRuntime !!}</style>
    @endif
@endif
