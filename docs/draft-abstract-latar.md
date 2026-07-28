# DRAF ABSTRAK & LATAR BELAKANG
## Skripsi: Aplikasi Sistem Pakar Untuk Mendiagnosa Penyakit Gigi dan Mulut Menggunakan Metode Forward Chaining Berbasis Web
**Penulis:** Lulu Najmi Rumaisha — NPM 202043501540 — Universitas Indraprasta PGRI, Juli 2024

> Catatan: Draf ini dibuat konsisten dengan aplikasi KPRJ (Klinik Pakar Rahman Junaidi — DentalExpert) dan dokumentasi `docs/`. Angka (14 penyakit, 47 gejala, 45 aturan) diambil langsung dari `database.sql`. Silakan sesuaikan nama pembimbing, tahun, dan detail teknis lain sebelum dimasukkan ke Word.

---

## ABSTRAK

A. Nama: Lulu Najmi Rumaisha, NPM: 202043501540

B. Judul Tugas Akhir: Aplikasi Sistem Pakar Untuk Mendiagnosa Penyakit Gigi dan Mulut Menggunakan Metode Forward Chaining Berbasis Web; Jakarta; Fakultas Teknik dan Ilmu Komputer; Program Studi Teknik Informatika; Universitas Indraprasta PGRI, Juli 2024.

C. Pembimbing: [Nama Pembimbing 1] dan [Nama Pembimbing 2]

D. Kata Kunci: Sistem Pakar, Diagnosa, Penyakit Gigi dan Mulut, Forward Chaining, Web.

E. Penyakit gigi dan mulut merupakan masalah kesehatan yang umum dijumpai dan menuntut penanganan yang cepat serta tepat. Namun, kurangnya pengetahuan masyarakat mengenai gejala dan penanganan awal seringkali menyebabkan keterlambatan mendapatkan perawatan yang sesuai, sehingga kondisi dapat memburuk menjadi infeksi yang lebih serius. Penelitian ini bertujuan mengembangkan sistem pakar yang dapat membantu masyarakat dalam mengidentifikasi kemungkinan penyakit gigi dan mulut berdasarkan gejala yang dialami, menggunakan metode *Forward Chaining*. Subjek penelitian ini adalah KPRJ (Klinik Pakar Rahman Junaidi / DentalExpert), dengan objek penelitian berupa gejala-gejala klinis pada rongga gigi dan mulut.

Metode *Forward Chaining* digunakan dalam pengembangan sistem ini untuk menentukan diagnosis berdasarkan gejala yang diinput oleh pengguna, mulai dari fakta yang diketahui (gejala) menuju aturan (aturan IF–THEN) hingga diperoleh kesimpulan (penyakit). Basis pengetahuan yang dibangun mencakup 14 penyakit (P01–P14), 47 gejala (G01–G47), dan 45 aturan diagnosa. Hasil penelitian ini adalah sebuah aplikasi sistem pakar berbasis web yang dirancang untuk mendiagnosa penyakit gigi dan mulut. Aplikasi ini menampilkan hasil diagnosa beserta tingkat keyakinan, memberikan informasi mengenai penyakit yang mungkin diderita, serta merekomendasikan tindakan penanganan awal yang dapat dilakukan sebelum berkonsultasi dengan tenaga medis.

---

## BAB I — PENDAHULUAN

### 1.1 Latar Belakang

Kesehatan gigi dan mulut merupakan bagian tak terpisahkan dari kesehatan tubuh secara keseluruhan. Berbagai gangguan pada rongga mulut seperti sariawan (*stomatitis*), karies (gigi berlubang), gingivitis, periodontitis, hingga kondisi yang lebih serius seperti kanker mulut, masih sering terdeteksi terlambat oleh masyarakat awam. Keterlambatan ini dipengaruhi oleh minimnya pemahaman mengenai tanda-tanda klinis awal, sehingga pengguna sering kali mengabaikan gejala ringan yang sebenarnya dapat diatasi sejak dini.

Di sisi lain, akses konsultasi langsung dengan dokter gigi atau tenaga medis tidak selalu mudah dilakukan kapan pun dibutuhkan. Kondisi ini memunculkan kebutuhan akan sebuah sarana bantuan pertama berbasis teknologi yang mampu memberikan gambaran awal mengenai kemungkinan penyakit berdasarkan gejala yang dirasakan. Sistem pakar (*expert system*) merupakan cabang kecerdasan buatan yang dirancang untuk meniru proses penalaran seorang pakar dalam memecahkan masalah pada bidang tertentu, dan sangat cocok diaplikasikan untuk keperluan diagnosis awal.

Penelitian ini mengembangkan aplikasi sistem pakar diagnosis penyakit gigi dan mulut berbasis web dengan menggunakan metode *Forward Chaining*. Metode ini melakukan penalaran maju, yaitu bergerak dari kumpulan fakta (gejala yang diinput pengguna) menuju sekumpulan aturan (*rule*) berbentuk *IF … THEN …*, sehingga pada akhirnya menghasilkan kesimpulan berupa satu atau beberapa penyakit yang paling mungkin dialami. Pendekatan berbasis web dipilih agar aplikasi dapat diakses dengan mudah melalui peramban (*browser*) tanpa instalasi tambahan, mendukung penggunaan baik oleh pasien maupun tenaga administratif klinik.

Aplikasi yang dibangun, KPRJ (DentalExpert), dilengkapi dengan basis pengetahuan yang mencakup 14 jenis penyakit gigi dan mulut (P01–P14), 47 gejala klinis (G01–G47), dan 45 aturan diagnosa. Setiap hasil diagnosa dilengkapi dengan tingkat keyakinan serta rekomendasi penanganan awal, sehingga pengguna memperoleh informasi yang terarah sebelum melakukan pemeriksaan lanjutan ke fasilitas kesehatan.

### 1.2 Rumusan Masalah

1. Bagaimanakah merancang dan membangun aplikasi sistem pakar berbasis web untuk mendiagnosa penyakit gigi dan mulut menggunakan metode *Forward Chaining*?
2. Bagaimanakah cara merepresentasikan basis pengetahuan berupa gejala dan aturan diagnosa ke dalam sistem agar dapat menghasilkan diagnosis yang akurat?
3. Sejauh mana tingkat akurasi sistem dalam memberikan diagnosis awal penyakit gigi dan mulut berdasarkan gejala yang diinput pengguna?

### 1.3 Tujuan Penelitian

1. Merancang dan membangun aplikasi sistem pakar berbasis web untuk mendiagnosa penyakit gigi dan mulut menggunakan metode *Forward Chaining*.
2. Merepresentasikan basis pengetahuan berupa gejala (47 gejala) dan aturan diagnosa (45 aturan) ke dalam sistem sehingga mampu menghasilkan diagnosis yang tepat bagi 14 penyakit (P01–P14).
3. Menguji tingkat akurasi sistem dalam memberikan diagnosis awal berdasarkan gejala yang diinput pengguna.

### 1.4 Manfaat Penelitian

1. **Bagi Masyarakat/Pasien:** Memberikan gambaran awal dan edukasi mengenai kemungkinan penyakit gigi dan mulut, serta rekomendasi penanganan pertama.
2. **Bagi Klinik (KPRJ/DentalExpert):** Membantu proses skrining awal dan pendokumentasian data pasien secara terstruktur.
3. **Bagi Akademisi:** Menjadi referensi pengembangan sistem pakar berbasis web dengan metode *Forward Chaining* pada domain kesehatan gigi dan mulut.

### 1.5 Batasan Masalah

Penelitian ini dibatasi pada:
1. Diagnosis 14 penyakit gigi dan mulut yang telah ditetapkan dalam basis pengetahuan (P01–P14).
2. Penggunaan 47 gejala klinis (G01–G47) sebagai masukan (*input*) sistem.
3. Penerapan metode *Forward Chaining* sebagai mesin inferensi tunggal.
4. Aplikasi berbasis web tanpa menggantikan peran diagnosis dokter gigi secara profesional.

---

## DAFTAR PENYAKIT (referensi — sesuai database.sql)

| Kode | Penyakit |
|------|----------|
| P01 | Stomatitis (Sariawan) |
| P02 | Abses Gigi |
| P03 | Karies (Gigi Berlubang) |
| P04 | Halitosis (Bau Mulut) |
| P05 | Periodontitis |
| P06 | Gingivitis (Radang Gusi) |
| P07 | Kanker Mulut |
| P08 | Abrasi Gigi |
| P09 | Herpes Labialis |
| P10 | Cheilitis |
| P11 | Maloklusi |
| P12 | Persistensi Gigi Sulung |
| P13 | Gigi Sensitif |
| P14 | Glositis |
