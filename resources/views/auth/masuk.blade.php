<x-layouts.tamu judul="Masuk">
    <div class="w-full max-w-100">
        <x-flash />

        <div class="kartu p-6">
            <div class="flex items-center gap-3">
                <x-logo besar />
                <div class="leading-tight">
                    <p class="text-base font-semibold">SISDAVET</p>
                    <p class="text-xs text-muted-foreground">Sistem Informasi Terpusat Data Veteran</p>
                </div>
            </div>

            <h1 class="mt-6 text-2xl font-semibold">Masuk</h1>

            <form method="POST" action="{{ route('login.store') }}" class="mt-4 space-y-4" data-kirim-sekali>
                @csrf

                <x-field label="Username" name="username" :wajib="true" autocomplete="username" autofocus besar />
                <x-field label="Kata sandi" name="password" type="password" :wajib="true" autocomplete="current-password" besar />

                <label for="ingat" class="flex items-center gap-2 text-sm">
                    <input id="ingat" name="ingat" type="checkbox" value="1" @checked(old('ingat'))
                           class="size-4 rounded-sm border-input accent-primary">
                    Ingat saya
                </label>

                <x-button type="submit" class="w-full" besar data-teks-proses="Memeriksa akun">Masuk</x-button>
            </form>

            <p class="mt-4 text-xs text-muted-foreground">
                Akun dibuat oleh Admin Pusat. Bila lupa kata sandi atau akun nonaktif, hubungi Admin Pusat.
            </p>
        </div>
    </div>
</x-layouts.tamu>
