// Perilaku kecil antarmuka tanpa pustaka tambahan.

// Laci menu di bawah 1024 px (DESIGN.md bagian 5).
const tombolMenu = document.getElementById('tombol-menu');
const sidebar = document.getElementById('sidebar');
const latarSidebar = document.getElementById('latar-sidebar');

function bukaMenu() {
    sidebar.dataset.terbuka = '';
    latarSidebar.hidden = false;
    tombolMenu.setAttribute('aria-expanded', 'true');
    sidebar.querySelector('a[href], button')?.focus();
}

function tutupMenu() {
    if (!('terbuka' in sidebar.dataset)) {
        return;
    }
    delete sidebar.dataset.terbuka;
    latarSidebar.hidden = true;
    tombolMenu.setAttribute('aria-expanded', 'false');
    tombolMenu.focus();
}

if (tombolMenu && sidebar && latarSidebar) {
    tombolMenu.addEventListener('click', bukaMenu);
    latarSidebar.addEventListener('click', tutupMenu);
    sidebar.querySelectorAll('[data-tutup-sidebar]').forEach((tombol) => tombol.addEventListener('click', tutupMenu));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            tutupMenu();
        }
    });
}

// Dialog: dibuka tombol data-buka-dialog="id", ditutup tombol data-tutup-dialog atau Escape.
// Fokus dikembalikan ke tombol pembuka setelah dialog ditutup.
document.addEventListener('click', (event) => {
    const pembuka = event.target.closest('[data-buka-dialog]');
    if (pembuka) {
        const dialog = document.getElementById(pembuka.dataset.bukaDialog);
        if (dialog) {
            dialog.pembuka = pembuka;
            dialog.showModal();
        }
    }

    const penutup = event.target.closest('[data-tutup-dialog]');
    if (penutup) {
        penutup.closest('dialog')?.close();
    }

    // Pesan hasil bertahan sampai ditutup pengguna.
    const penutupFlash = event.target.closest('[data-tutup-flash]');
    if (penutupFlash) {
        penutupFlash.closest('[data-flash]')?.remove();
    }
});

document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('close', () => dialog.pembuka?.focus());
});

function tombolKirim(form) {
    return [...form.elements].filter((el) => el.tagName === 'BUTTON' && el.type === 'submit');
}

// Form dengan data-kirim-sekali: tombol kirim dinonaktifkan saat diproses agar tidak terkirim dua kali.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches('[data-kirim-sekali]')) {
        return;
    }
    if (form.dataset.sedangDikirim) {
        event.preventDefault();
        return;
    }
    form.dataset.sedangDikirim = '1';

    // Ditunda satu putaran agar nilai tombol kirim tetap ikut terkirim.
    // form.elements juga memuat tombol di luar form yang memakai atribut form="id".
    setTimeout(() => {
        tombolKirim(form).forEach((tombol) => {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
            if (tombol.dataset.teksProses) {
                tombol.textContent = tombol.dataset.teksProses;
            }
        });
    }, 0);
});

// Bila halaman dipulihkan dari riwayat peramban (tombol Kembali), aktifkan lagi tombol kirim.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    document.querySelectorAll('form[data-sedang-dikirim]').forEach((form) => {
        delete form.dataset.sedangDikirim;
        tombolKirim(form).forEach((tombol) => {
            tombol.disabled = false;
            tombol.removeAttribute('aria-busy');
        });
    });
});

// Layar verifikasi: centang tanda tangan atasan mengaktifkan tombol keputusan (data-perlu-ttd)
// dan nilainya disalin ke input tersembunyi di setiap form dialog (data-salin-ttd).
// Tombol dengan data-terkunci tetap nonaktif, misalnya Teruskan saat dokumen wajib belum lengkap.
// Server tetap memeriksa centang ini, jadi aturan tidak bergantung pada JavaScript.
const centangTtd = document.querySelector('[data-ttd-atasan]');

function sinkronTtd() {
    const dicentang = centangTtd.checked;
    document.querySelectorAll('[data-perlu-ttd]').forEach((tombol) => {
        tombol.disabled = !dicentang || tombol.hasAttribute('data-terkunci');
    });
    document.querySelectorAll('[data-salin-ttd]').forEach((input) => {
        input.value = dicentang ? '1' : '0';
    });
}

if (centangTtd) {
    centangTtd.addEventListener('change', sinkronTtd);
    sinkronTtd();
}

// Dialog yang gagal divalidasi dibuka lagi setelah halaman dimuat ulang agar pesan galatnya terlihat.
// Centang dipulihkan karena dialog keputusan hanya bisa dibuka setelah kotak dicentang.
document.querySelectorAll('dialog[data-buka-otomatis]').forEach((dialog) => {
    if (centangTtd) {
        centangTtd.checked = true;
        sinkronTtd();
    }
    dialog.showModal();
});

// Layar penetapan: isian golongan tampil untuk MS, alasan untuk TMS.
// Server tetap memvalidasi keduanya, jadi tampilan ini hanya memudahkan.
const formPenetapan = document.querySelector('[data-form-penetapan]');

function hasilDipilih() {
    return formPenetapan.querySelector('[data-pilih-hasil]:checked')?.value ?? '';
}

function tampilkanIsianHasil() {
    const hasil = hasilDipilih();
    document.querySelectorAll('[data-untuk-hasil]').forEach((bagian) => {
        bagian.hidden = bagian.dataset.untukHasil !== hasil;
    });
}

if (formPenetapan) {
    formPenetapan.querySelectorAll('[data-pilih-hasil]').forEach((radio) => radio.addEventListener('change', tampilkanIsianHasil));
    tampilkanIsianHasil();

    // Ringkasan di dialog konfirmasi diambil dari isian form saat tombol Tetapkan hasil ditekan.
    document.querySelector('[data-buka-dialog="dialog-penetapan"]')?.addEventListener('click', () => {
        const hasil = hasilDipilih();
        const isi = (kunci, teks) => {
            document.querySelector(`[data-ringkasan="${kunci}"]`).textContent = teks || 'Belum diisi';
        };
        const golongan = formPenetapan.querySelector('#golongan_id');
        const tanggal = formPenetapan.querySelector('#tanggal_sidang').valueAsDate;

        isi('hasil', { MS: 'Memenuhi syarat (MS)', TMS: 'Tidak memenuhi syarat (TMS)' }[hasil] ?? 'Belum dipilih');
        isi('golongan', golongan.value ? golongan.selectedOptions[0].textContent.trim() : '');
        isi('tanggal_sidang', tanggal ? tanggal.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' }) : '');
        isi('nomor_berita_acara', formPenetapan.querySelector('#nomor_berita_acara').value.trim());
        document.querySelectorAll('[data-ringkasan-baris]').forEach((el) => {
            el.hidden = el.dataset.ringkasanBaris !== hasil;
        });
    });
}
