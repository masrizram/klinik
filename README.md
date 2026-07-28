# KPRJ Abdullah & Apotek Nabilah
### Sistem Pakar Diagnosis Penyakit Gigi & Mulut (Metode Forward Chaining)

Aplikasi web PHP murni (tanpa framework) untuk membantu pasien mendapatkan diagnosis
awal penyakit gigi & mulut berdasarkan gejala yang dipilih, menggunakan metode
**Forward Chaining** (penalaran maju dari gejala → aturan → kesimpulan).

---

## Struktur Folder

```text
klinik/
├── assets/            # CSS & JavaScript front-end + vendor lokal (Tailwind, DaisyUI, dll)
│   ├── css/style.css
│   ├── js/            # JS dipisah per modul (admin-<fitur>.js) agar mudah dibaca
│   └── vendor/        # Library pihak ketiga (offline, tanpa CDN)
├── config/            # Konfigurasi pusat (koneksi, error handler, konstanta)
│   ├── config.php     # APP_URL, kredensial DB, TIMEZONE, error log
│   └── keywords.php   # Pemetaan keyword anamnesis -> gejala
├── docs/              # Dokumen skripsi (bab, UML, flowchart) — di-host di GitHub Pages
├── includes/          # Komponen tampilan yang dipakai ulang (header, navbar, sidebar, footer)
│   ├── header.php
│   ├── navbar.php
│   ├── sidebar.php
│   ├── footer.php
│   └── functions.php  # Fungsi bantuan (URL, CSRF, escape, export, dll)
├── logs/              # Log error (tidak bisa diakses publik)
├── modules/           # Logika aplikasi, dikelompokkan berdasarkan fitur
│   ├── libraries/     # Kelas inti (Database, Auth, Session, ExpertEngine)
│   ├── auth/          # Login, logout, ganti password
│   ├── expert/        # Sisi pasien (diagnosa, hasil, edukasi)
│   └── admin/         # Sisi admin, tiap fitur di folder sendiri:
│       ├── symptoms/  #   gejala     -> index.php (tampilan) + ajax.php (handler POST ajax_*)
│       ├── diseases/  #   penyakit   -> index.php + ajax.php
│       ├── rules/     #   aturan     -> index.php + ajax.php
│       ├── patients/  #   pasien     -> index.php + ajax.php
│       ├── diagnosis/ #   diagnosis  -> index.php + ajax.php
│       ├── queue/     #   antrian    -> index.php + ajax.php
│       ├── users/     #   pengguna   -> index.php + ajax.php
│       └── reports/   #   laporan
│   Tiap modul punya `views/index.view.php` (HTML render) dipisah dari `index.php` (prep data).
├── scripts/           # Skrip bantuan (dump DB, cek data, unduh vendor)
├── uploads/           # File unggahan (gambar penyakit, dll)
├── index.php          # Beranda / landing page
├── .htaccess          # Aturan server & security headers
├── database.sql       # Struktur & data awal database
└── README.md
```

> **Catatan pola admin**: `index.php` hanya menangani render halaman (GET),
> sedangkan request POST ber-awalan `ajax_*` didelegasikan ke `ajax.php`.
> Front-end (JavaScript) tetap memanggil `index.php` — tidak perlu diubah.

## Cara Instalasi (XAMPP)

1. Letakkan folder `KPRJ` di `C:\xampp\htdocs\`.
2. Nyalakan Apache & MySQL di XAMPP Control Panel.
3. Buat database `klinik_gigi`, lalu impor `database.sql`.
4. Buka `http://localhost/KPRJ` di browser.

## Akun Default

| Role  | Username | Password |
|-------|----------|----------|
| Admin | admin    | (lihat seed data di `klinik_gigi.sql`) |

> Catatan: password disimpan dengan `password_hash()` (bcrypt). Ganti lewat menu
> "Ganti Password" setelah login.

## Dokumentasi Online (GitHub Pages)

Seluruh dokumen skripsi (Bab I–V, UML, flowchart, manual book) sudah di-hosting
secara gratis di GitHub Pages dan bisa dibuka **tanpa instalasi** oleh dosen/penguji:

🔗 **https://masrizram.github.io/klinik/**

Daftar isi dokumentasi (juga tersedia di `docs/index.html`):
- `docs/index.html` — beranda & indeks dokumen
- `docs/skripsi-kprj.html` — naskah skripsi lengkap (Bab I–V)
- `docs/bab1-2.html`, `docs/bab3-4.html`, `docs/bab5.html` — per bab
- `docs/uml-diagrams.html` — diagram UML (use case, class, activity, sequence)
- `docs/use-case-diagram.html` — diagram use case
- `docs/rule-tree.html` — pohon aturan (rule tree)
- `docs/forward-chaining-flow.html` — alur Forward Chaining
- `docs/manual-book.html` — manual book / panduan penggunaan

> Sumber GitHub Pages diambil dari folder `docs/` pada branch `main`
> (pengaturan: Settings → Pages → Build from `main` /docs folder).

## Alur Diagnosis (Forward Chaining)

1. Pasien memilih ≥ 2 gejala + keluhan tambahan (anamnesis).
2. `ExpertEngine::diagnose()` memuat basis pengetahuan (gejala, penyakit, aturan).
3. Setiap aturan dicek dengan *weighted partial matching* (gejala MAYOR wajib cocok).
4. Hasil diurutkan berdasarkan skor tertinggi → diagnosis utama + diagnosis banding.

## Catatan Teknis

- **Bahasa**: PHP 8.2, MySQL/MariaDB (PDO).
- **Keamanan**: CSRF token, password bcrypt, prepared statement, `htmlspecialchars` pada output.
- **Front-end**: Tailwind CSS + DaisyUI + Font Awesome (**vendored lokal** di `assets/vendor/` — jalan **offline**, tanpa internet saat demo).
- **Tidak** memakai Composer/framework — sengaja agar mudah dipahami untuk skripsi.
