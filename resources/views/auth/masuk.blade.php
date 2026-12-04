<x-layouts.tamu judul="Masuk">
    <div class="w-full max-w-sm">
        <x-flash />

        <div class="rounded-card border border-line bg-surface p-6">
            <h1 class="text-2xl font-semibold">Masuk ke SISDAVET</h1>
            <p class="mt-1 text-sm text-muted">Gunakan akun operator atau admin dari satuan Anda.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" data-kirim-sekali>
                @csrf

                <x-field label="Username" name="username" :wajib="true" autocomplete="username" autofocus />
                <x-field label="Kata sandi" name="password" type="password" :wajib="true" autocomplete="current-password" />

                <x-button type="submit" class="w-full" data-teks-proses="Memeriksa akun">Masuk</x-button>
            </form>
        </div>

        <p class="mt-4 text-sm text-muted">
            Akun dibuat oleh Admin Pusat. Bila lupa kata sandi atau akun nonaktif, hubungi Admin Pusat.
        </p>
    </div>
</x-layouts.tamu>
