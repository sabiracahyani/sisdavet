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
    setTimeout(() => {
        form.querySelectorAll('button[type="submit"]').forEach((tombol) => {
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
        form.querySelectorAll('button[type="submit"]').forEach((tombol) => {
            tombol.disabled = false;
            tombol.removeAttribute('aria-busy');
        });
    });
});
