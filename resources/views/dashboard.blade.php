<x-layouts.app judul="Dashboard">
    <x-page-header judul="Dashboard"
                   :keterangan="$pengguna->kodePeran()->label().', '.$pengguna->satuan->nama" />

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Cakupan data adalah informasi nyata dari hierarki satuan (FR-002). --}}
        <section aria-labelledby="judul-cakupan" class="rounded-card border border-line bg-surface p-6 lg:col-span-1">
            <h2 id="judul-cakupan" class="text-xl font-semibold">Cakupan data Anda</h2>

            @if ($satuanCakupan === null)
                <p class="mt-2 text-sm">Seluruh satuan di Indonesia.</p>
            @elseif ($satuanCakupan->isEmpty())
                <p class="mt-2 text-sm">Belum ada TP-II yang berinduk ke {{ $pengguna->satuan->nama }}.</p>
                <p class="mt-1 text-sm text-muted">Data cavet akan tampil setelah TP-II didaftarkan di bawah satuan ini.</p>
            @else
                <p class="mt-2 text-sm text-muted">
                    {{ $satuanCakupan->count() === 1 ? 'Data satuan berikut:' : 'Data dari '.$satuanCakupan->count().' satuan berikut:' }}
                </p>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($satuanCakupan as $satuan)
                        <li>{{ $satuan->nama }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="judul-ringkasan" class="rounded-card border border-line bg-surface p-6 lg:col-span-2">
            <h2 id="judul-ringkasan" class="text-xl font-semibold">Ringkasan statistik</h2>
            {{-- TODO Sprint 5: ubin per jenis veteran dan sebaran provinsi (FR-016). --}}
            <p class="mt-2 text-sm">Ringkasan statistik cavet dan veteran belum tersedia pada versi ini.</p>
            <p class="mt-1 text-sm text-muted">Bagian ini akan menampilkan jumlah veteran per jenis dan sebaran per provinsi dalam cakupan Anda.</p>
        </section>
    </div>
</x-layouts.app>
