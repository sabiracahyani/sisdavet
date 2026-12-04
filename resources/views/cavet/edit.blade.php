<x-layouts.app judul="Ubah cavet">
    <x-page-header judul="Ubah data cavet" :keterangan="$cavet->nama">
        <x-slot:remah>
            <a href="{{ route('cavet.index') }}" class="text-brand-900 hover:underline">Data cavet</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('cavet.show', $cavet) }}" class="text-brand-900 hover:underline">{{ $cavet->nama }}</a>
            <span aria-hidden="true">/</span> Ubah
        </x-slot:remah>
        <x-slot:lencana><x-status-badge :status="$cavet->status->kode" /></x-slot:lencana>
    </x-page-header>

    {{-- Untuk status DIKEMBALIKAN tampil catatan pengembali dan sisa hari kerja (FR-004, FR-022). --}}
    @include('cavet._pengembalian')

    @include('cavet._form', [
        'aksi' => route('cavet.update', $cavet),
        'metode' => 'PUT',
        'labelSimpan' => 'Simpan perubahan',
        'urlBatal' => route('cavet.show', $cavet),
    ])
</x-layouts.app>
