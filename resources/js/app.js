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

// Tombol mata pada isian kata sandi: menampilkan atau menyembunyikan isinya.
// Tombol baru terlihat setelah JavaScript aktif (atribut hidden dilepas di sini).
document.querySelectorAll('[data-intip-sandi]').forEach((wadah) => {
    const isian = wadah.querySelector('input');
    const tombol = wadah.querySelector('button');
    const ikonTampil = tombol.querySelector('[data-ikon-tampil]');
    const ikonSembunyi = tombol.querySelector('[data-ikon-sembunyi]');

    tombol.hidden = false;
    tombol.addEventListener('click', () => {
        const terlihat = isian.type === 'password';
        isian.type = terlihat ? 'text' : 'password';
        tombol.setAttribute('aria-pressed', String(terlihat));
        tombol.setAttribute('aria-label', terlihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        ikonTampil.classList.toggle('hidden', terlihat);
        ikonSembunyi.classList.toggle('hidden', !terlihat);
        isian.focus();
    });

    // Kata sandi disembunyikan lagi sebelum dikirim, agar tidak tersimpan peramban sebagai teks biasa.
    isian.form?.addEventListener('submit', () => {
        isian.type = 'password';
    });
});

// Pilihan dengan pencarian untuk select[data-cari] (pola combobox ARIA).
// Select asli tetap ada (disembunyikan) dan tetap dikirim bersama form, jadi validasi server tidak berubah.
// Isian teks mengambil alih id select agar label, teks bantu, dan pesan galat tetap terhubung.
let nomorPilihan = 0;

function normalkan(teks) {
    return teks.toLocaleLowerCase('id-ID').normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
}

function pasangPencarian(select) {
    nomorPilihan += 1;
    const idAsli = select.id;
    const idDaftar = `pilihan-${nomorPilihan}`;

    // Daftar pilihan dari option dan optgroup. Option kosong (misalnya "Pilih provinsi") menjadi teks petunjuk.
    const kosong = [...select.options].find((o) => o.value === '');
    const pilihan = [...select.options].filter((o) => o.value !== '').map((o, i) => ({
        nilai: o.value,
        teks: o.textContent.trim(),
        grup: o.parentElement.tagName === 'OPTGROUP' ? o.parentElement.label : null,
        id: `${idDaftar}-${i}`,
    }));

    const wadah = document.createElement('div');
    wadah.className = 'relative';

    const isian = document.createElement('input');
    isian.type = 'text';
    isian.id = idAsli;
    isian.autocomplete = 'off';
    isian.placeholder = kosong ? kosong.textContent.trim() : 'Ketik untuk mencari';
    isian.className = `${select.className} pr-10 placeholder:text-muted`;
    isian.setAttribute('role', 'combobox');
    isian.setAttribute('aria-autocomplete', 'list');
    isian.setAttribute('aria-expanded', 'false');
    isian.setAttribute('aria-controls', idDaftar);
    ['aria-describedby', 'aria-invalid'].forEach((atribut) => {
        if (select.hasAttribute(atribut)) {
            isian.setAttribute(atribut, select.getAttribute(atribut));
        }
    });

    const panah = document.createElement('span');
    panah.className = 'pointer-events-none absolute inset-y-0 right-0 flex w-10 items-center justify-center text-muted';
    panah.setAttribute('aria-hidden', 'true');
    panah.innerHTML = '<svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5.5 8l4.5 4.5L14.5 8"/></svg>';

    const daftar = document.createElement('ul');
    daftar.id = idDaftar;
    daftar.hidden = true;
    daftar.setAttribute('role', 'listbox');
    daftar.className = 'absolute left-0 right-0 z-30 mt-1 max-h-64 overflow-auto rounded-control border border-line-strong bg-surface py-1 text-base md:text-sm shadow-md';

    // Select asli disembunyikan dari tampilan dan pembaca layar, tetapi tetap ikut terkirim.
    select.id = `${idAsli}-asli`;
    select.hidden = true;
    select.setAttribute('aria-hidden', 'true');
    select.tabIndex = -1;

    select.parentNode.insertBefore(wadah, select);
    wadah.append(isian, panah, daftar, select);

    let tampil = [];
    let aktif = -1;

    const teksTerpilih = () => pilihan.find((p) => p.nilai === select.value)?.teks ?? '';

    function gambar(kataKunci) {
        const kunci = normalkan(kataKunci);
        tampil = kunci === '' ? pilihan : pilihan.filter((p) => normalkan(`${p.teks} ${p.grup ?? ''}`).includes(kunci));
        daftar.replaceChildren();

        if (tampil.length === 0) {
            const li = document.createElement('li');
            li.className = 'px-3 py-2 text-muted';
            li.textContent = 'Tidak ada pilihan yang cocok.';
            daftar.append(li);
            return;
        }

        let grupSebelum = null;
        tampil.forEach((p, i) => {
            if (p.grup && p.grup !== grupSebelum) {
                const judul = document.createElement('li');
                judul.setAttribute('role', 'presentation');
                judul.className = 'px-3 pt-2 pb-1 text-xs font-semibold text-muted';
                judul.textContent = p.grup;
                daftar.append(judul);
                grupSebelum = p.grup;
            }
            const li = document.createElement('li');
            li.id = p.id;
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', String(p.nilai === select.value));
            li.className = 'cursor-pointer px-3 py-2 min-h-11 md:min-h-0 flex items-center hover:bg-brand-50 aria-selected:font-semibold aria-selected:text-brand-900';
            li.textContent = p.teks;
            // mousedown agar pilihan terambil sebelum isian kehilangan fokus.
            li.addEventListener('mousedown', (event) => {
                event.preventDefault();
                pilih(i);
            });
            daftar.append(li);
        });
    }

    function sorot(indeks) {
        daftar.querySelectorAll('[role="option"]').forEach((li) => li.classList.remove('bg-brand-100'));
        aktif = indeks;
        if (indeks < 0 || !tampil[indeks]) {
            isian.removeAttribute('aria-activedescendant');
            return;
        }
        const li = document.getElementById(tampil[indeks].id);
        li.classList.add('bg-brand-100');
        li.scrollIntoView({ block: 'nearest' });
        isian.setAttribute('aria-activedescendant', li.id);
    }

    // Daftar dibuka ke atas bila ruang di bawah isian tidak cukup, misalnya dekat tombol Simpan yang melekat di bawah.
    function aturArah() {
        const kotak = isian.getBoundingClientRect();
        const keAtas = window.innerHeight - kotak.bottom < 280 && kotak.top > window.innerHeight - kotak.bottom;
        daftar.classList.toggle('bottom-full', keAtas);
        daftar.classList.toggle('mb-1', keAtas);
        daftar.classList.toggle('mt-1', !keAtas);
    }

    function buka() {
        if (!daftar.hidden) {
            return;
        }
        gambar(isian.value === teksTerpilih() ? '' : isian.value);
        aturArah();
        daftar.hidden = false;
        isian.setAttribute('aria-expanded', 'true');
        sorot(tampil.findIndex((p) => p.nilai === select.value));
    }

    function tutup() {
        daftar.hidden = true;
        isian.setAttribute('aria-expanded', 'false');
        sorot(-1);
    }

    function pilih(indeks) {
        const p = tampil[indeks];
        if (!p) {
            return;
        }
        select.value = p.nilai;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        isian.value = p.teks;
        tutup();
    }

    isian.value = teksTerpilih();
    isian.addEventListener('focus', () => isian.select());
    isian.addEventListener('click', buka);
    isian.addEventListener('input', () => {
        if (daftar.hidden) {
            aturArah();
        }
        daftar.hidden = false;
        isian.setAttribute('aria-expanded', 'true');
        gambar(isian.value);
        sorot(tampil.length > 0 ? 0 : -1);
    });

    isian.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (daftar.hidden) {
                buka();
                return;
            }
            const langkah = event.key === 'ArrowDown' ? 1 : -1;
            sorot(Math.min(Math.max(aktif + langkah, 0), tampil.length - 1));
        } else if (event.key === 'Enter' && !daftar.hidden) {
            // Enter memilih, tidak mengirim form.
            event.preventDefault();
            pilih(aktif);
        } else if (event.key === 'Escape' && !daftar.hidden) {
            event.preventDefault();
            isian.value = teksTerpilih();
            tutup();
        }
    });

    // Saat fokus pindah: teks kosong berarti pilihan dikosongkan, teks lain yang tidak cocok dikembalikan.
    isian.addEventListener('blur', () => {
        if (isian.value.trim() === '' && kosong) {
            select.value = '';
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        isian.value = teksTerpilih();
        tutup();
    });
}

document.querySelectorAll('select[data-cari]').forEach(pasangPencarian);
