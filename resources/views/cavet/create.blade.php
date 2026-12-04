<x-layouts.app judul="Tambah cavet">
    <x-page-header judul="Tambah cavet" keterangan="Data tersimpan sebagai draft dan belum dikirim ke TP-I.">
        <x-slot:remah>
            <a href="{{ route('cavet.index') }}" class="text-brand-900 hover:underline">Data cavet</a>
            <span aria-hidden="true">/</span> Tambah cavet
        </x-slot:remah>
    </x-page-header>

    @include('cavet._form', [
        'aksi' => route('cavet.store'),
        'metode' => 'POST',
        'labelSimpan' => 'Simpan sebagai draft',
        'urlBatal' => route('cavet.index'),
    ])
</x-layouts.app>
