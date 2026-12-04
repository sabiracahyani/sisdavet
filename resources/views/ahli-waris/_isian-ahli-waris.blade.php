{{--
    Isian satu ahli waris (FR-018). Dipakai di form ajukan dan form tambah ahli waris.
    Daftar isian final [Perlu Validasi Pusvet]. TODO validasi: Q-19
    Variabel: $hubungan.
--}}
@php
    $kelasPilihan = 'block w-full h-11 md:h-10 px-3 rounded-control border bg-surface text-base md:text-sm text-ink '
        .($errors->has('hubungan_keluarga_id') ? 'border-danger' : 'border-line-strong');
    $kelasAlamat = 'block w-full rounded-control border bg-surface px-3 py-2 text-base md:text-sm text-ink '
        .($errors->has('alamat') ? 'border-danger' : 'border-line-strong');
@endphp

<div class="mt-4 -mb-4 grid gap-x-4 md:grid-cols-2 [&>*]:mb-4">
    <x-field label="Nama ahli waris" name="nama" wajib maxlength="150" autocomplete="off" />
    <x-field label="NIK" name="nik" wajib inputmode="numeric" maxlength="20" autocomplete="off"
             bantuan="16 digit angka sesuai KTP ahli waris." class="angka-tetap" />
    <x-field label="Tanggal lahir" name="tanggal_lahir" type="date" wajib :max="now()->subDay()->format('Y-m-d')" />
    <x-field label="Hubungan dengan veteran" name="hubungan_keluarga_id" wajib>
        <select id="hubungan_keluarga_id" name="hubungan_keluarga_id" required class="{{ $kelasPilihan }}"
                @error('hubungan_keluarga_id') aria-describedby="hubungan_keluarga_id-galat" aria-invalid="true" @enderror>
            <option value="">Pilih hubungan</option>
            @foreach ($hubungan as $h)
                <option value="{{ $h->id }}" @selected((string) old('hubungan_keluarga_id') === (string) $h->id)>{{ $h->nama }}</option>
            @endforeach
        </select>
    </x-field>
    <div class="md:col-span-2 grid grid-rows-subgrid row-span-4">
        <x-field label="Alamat" name="alamat" wajib>
            <textarea id="alamat" name="alamat" rows="3" maxlength="1000" required class="{{ $kelasAlamat }}"
                      @error('alamat') aria-describedby="alamat-galat" aria-invalid="true" @enderror>{{ old('alamat') }}</textarea>
        </x-field>
    </div>
</div>
