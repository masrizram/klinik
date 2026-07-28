MANUAL BOOK
SISTEM PAKAR DIAGNOSIS PENYAKIT GIGI & MULUT
DENGAN METODE FORWARD CHAINING
MENGGUNAKAN WEB APPLICATIONS

DentalExpert merupakan aplikasi berbasis web yang dikembangkan untuk membantu
masyarakat dan tenaga medis dalam melakukan diagnosis awal penyakit gigi dan mulut
menggunakan sistem pakar dengan metode Forward Chaining. Selain melakukan diagnosis,
aplikasi juga menyediakan fitur edukasi penyakit, pengelolaan data pasien, manajemen
antrian, serta pembuatan laporan yang dapat diakses oleh admin klinik.

Aplikasi ini bertujuan untuk:
1. Memberikan diagnosis awal penyakit gigi dan mulut secara cepat dan mudah.
2. Menyediakan edukasi mengenai berbagai penyakit gigi dan mulut.
3. Melakukan pengelolaan data pasien secara terstruktur.
4. Menyediakan sistem antrian praktek dokter gigi.
5. Menghasilkan laporan lengkap untuk monitoring dan evaluasi.
6. Membantu tenaga medis dalam proses pendokumentasian diagnosis.

Panduan Menggunakan Aplikasi:

1. Beranda
Beranda merupakan halaman utama aplikasi yang menampilkan informasi umum mengenai
sistem pakar DentalExpert. Halaman ini dapat diakses tanpa login.
Langkah-langkah:
a. Buka aplikasi di browser.
b. Sistem menampilkan halaman Beranda.
c. Baca informasi dan statistik yang disediakan.
d. Pilih menu sesuai kebutuhan:
   1) Mulai Diagnosis - untuk melakukan diagnosis penyakit gigi
   2) Edukasi - untuk melihat informasi penyakit gigi dan mulut
   3) Dashboard - untuk masuk sebagai admin (memerlukan login)

2. Login
Halaman Login digunakan untuk melakukan autentikasi pengguna admin sebelum dapat
mengakses panel administrasi aplikasi.
Langkah-langkah:
a. Buka aplikasi.
b. Klik tombol Dashboard atau akses URL admin.
c. Masukkan Username.
d. Masukkan Password.
e. Klik tombol Login.
f. Sistem akan memverifikasi akun.
g. Jika pertama kali login, sistem akan memaksa pengguna mengganti password.
h. Jika berhasil, akan masuk ke Dashboard Admin.

3. Ubah Password
Halaman Ubah Password muncul secara otomatis setelah pengguna melakukan login
pertama kali. Fitur ini memastikan keamanan akun pengguna.
Langkah-langkah:
a. Sistem menampilkan halaman Ubah Password.
b. Masukkan Password Saat Ini.
c. Masukkan Password Baru (minimal 6 karakter).
d. Masukkan Konfirmasi Password Baru.
e. Klik tombol Ubah Password.
f. Sistem akan memverifikasi dan memperbarui password.
g. Sistem otomatis diarahkan ke Dashboard Admin.

4. Dashboard Admin
Dashboard Admin merupakan halaman utama setelah pengguna berhasil login. Halaman ini
menampilkan ringkasan informasi dan statistik aplikasi secara keseluruhan.
Langkah-langkah:
a. Login ke aplikasi sebagai admin.
b. Sistem menampilkan Dashboard Admin.
c. Lihat ringkasan statistik:
   1) Total Pasien - jumlah pasien terdaftar
   2) Diagnosis Hari Ini - jumlah diagnosis yang dilakukan hari ini
   3) Antrian - jumlah pasien dalam antrian
   4) Pending - jumlah diagnosis yang menunggu persetujuan
   5) Penyakit - jumlah data penyakit yang terdaftar
   6) Gejala - jumlah data gejala yang terdaftar
   7) Aturan - jumlah aturan diagnosa yang terdaftar
d. Lihat 5 diagnosis terbaru yang dilakukan.
e. Pilih menu pada sidebar sesuai kebutuhan.

5. Diagnosa Penyakit Gigi
Fitur Diagnosa merupakan fitur utama aplikasi yang dapat diakses oleh publik tanpa
login. Fitur ini menggunakan metode Forward Chaining untuk memberikan diagnosis
awal berdasarkan gejala yang dipilih pengguna.
Langkah-langkah:
a. Buka aplikasi di Beranda atau klik menu Mulai Diagnosis.
b. Isi data pasien (opsional):
   - Nama
   - Usia
c. Pilih gejala yang Anda alami dari daftar yang tersedia.
d. Gunakan kolom pencarian untuk menemukan gejala dengan lebih mudah.
e. Pilih minimal 2 gejala untuk diagnosis yang lebih akurat.
f. Masukkan keluhan tambahan (anamnesis) jika diinginkan.
g. Klik tombol Mulai Diagnosis.
h. Sistem memproses gejala menggunakan mesin inferensi Forward Chaining.
i. Sistem menampilkan hasil diagnosis.

Input Parameter:
- Nama (opsional)
- Usia (opsional)
- Gejala yang dialami (minimal 2 gejala)
- Anamnesis (keluhan tambahan, opsional)

Hasil yang Ditampilkan:
- Diagnosis utama (penyakit dengan aturan terpenuhi terbanyak)
- Persentase kecocokan
- Diagnosis banding (penyakit lain yang mungkin)
- Deskripsi penyakit
- Solusi dan penanganan
- Pencegahan
- Aturan yang terpenuhi (Forward Chaining)

6. Hasil Diagnosis
Halaman Hasil Diagnosis menampilkan lengkapnya hasil diagnosis setelah pengguna
melakukan proses diagnosa.
Fitur yang ditampilkan:
a. Diagnosis Utama
   - Nama penyakit
   - Jumlah aturan terpenuhi
   - Persentase kecocokan

b. Informasi Pasien
   - Nama
   - Usia

c. Gejala yang Dipilih
   - Daftar gejala yang dipilih oleh pengguna

d. Deskripsi Penyakit
   - Penjelasan lengkap mengenai penyakit yang didiagnosis

e. Solusi & Penanganan
   - Langkah-langkah penanganan yang direkomendasikan

f. Pencegahan
   - Tips pencegahan untuk menghindari penyakit tersebut

g. Aturan yang Terpenuhi
   - Daftar aturan Forward Chaining yang terpicu
   - Gejala yang cocok untuk setiap aturan

h. Diagnosis Banding
   - Daftar penyakit lain yang mungkin sesuai gejala

i. Tombol Aksi
   - Diagnosis Ulang - untuk melakukan diagnosa kembali
   - Cetak Hasil - untuk mencetak hasil diagnosis
   - Kembali ke Beranda

7. Edukasi Penyakit Gigi
Menu Edukasi menyediakan informasi lengkap mengenai berbagai penyakit gigi dan mulut
yang tersedia dalam basis pengetahuan sistem pakar. Edukasi dapat diakses oleh publik
tanpa login.
Langkah-langkah:
a. Dari Beranda, klik tombol Edukasi.
b. Sistem menampilkan daftar penyakit dalam bentuk kartu.
c. Lihat informasi penyakit yang tersedia (14 penyakit: Stomatitis, Abses Gigi, Karies, Halitosis, Periodontitis, Gingivitis, Kanker Mulut, Abrasi Gigi, Herpes Labialis, Cheilitis, Maloklusi, Persistensi Gigi Sulung, Gigi Sensitif, Glositis).
d. Klik "Baca Selengkapnya" pada kartu penyakit untuk melihat detail.
e. Baca deskripsi, solusi, dan pencegahan penyakit.

Fitur:
a. Menampilkan daftar penyakit dalam grid responsif.
b. Menampilkan kode penyakit.
c. Menampilkan gambar penyakit (jika tersedia).
d. Menampilkan deskripsi singkat.
e. Menampilkan detail lengkap (deskripsi, solusi, pencegahan).

8. Manajemen Pasien
Fitur Manajemen Pasien digunakan admin untuk mengelola data pasien klinik.
Langkah-langkah:
a. Login ke aplikasi sebagai admin.
b. Pilih menu Pasien pada sidebar.
c. Sistem menampilkan daftar pasien yang terdaftar.
d. Pilih aksi yang diinginkan:
   1) Tambah Pasien
   2) Edit Pasien
   3) Hapus Pasien

Fitur:
a. Melihat data - menampilkan daftar pasien dalam tabel
b. Mencari data - mencari pasien berdasarkan nama atau No. RM
c. Menambah data - menambahkan pasien baru
d. Mengubah data - memperbarui data pasien
e. Menghapus data - menghapus data pasien

Penjelasan Fitur:

a. Tambah Pasien
Halaman ini digunakan untuk menambahkan data pasien baru ke dalam database.
Langkah-langkah:
1) Klik tombol Tambah Pasien.
2) Isi data pasien:
   - No. Rekam Medis
   - Nama Lengkap
   - Jenis Kelamin
   - Tanggal Lahir / Usia
   - Nomor Telepon
   - Alamat
   - Alergi
   - Riwayat Medis
3) Klik tombol Simpan.
4) Sistem menyimpan data pasien ke database.

b. Edit Pasien
Digunakan untuk memperbarui data pasien yang telah tersimpan.
Langkah-langkah:
1) Klik tombol Edit pada baris data pasien yang ingin diubah.
2) Perbarui data sesuai kebutuhan.
3) Klik tombol Simpan.
4) Sistem memperbarui data pasien di database.

c. Hapus Pasien
Digunakan untuk menghapus data pasien yang tidak diperlukan.
Langkah-langkah:
1) Klik tombol Hapus pada baris data pasien.
2) Konfirmasi penghapusan.
3) Sistem menghapus data pasien dari database.

9. Manajemen Antrian
Fitur Manajemen Antrian digunakan untuk mengelola antrian pasien di klinik.
Langkah-langkah:
a. Login ke aplikasi sebagai admin.
b. Pilih menu Antrian pada sidebar.
c. Sistem menampilkan daftar antrian pasien.
d. Lihat informasi antrian:
   - No. Antrian
   - Nama Pasien
   - Keluhan
   - Status antrian
   - Dokter yang ditugaskan
e. Kelola status antrian dengan tombol aksi:
   1) Panggil - untuk memanggil pasien (status menunggu dipanggil)
   2) Mulai - untuk memulai pemeriksaan (status sedang dipanggil)
   3) Selesai - untuk menyelesaikan pemeriksaan (status sedang diperiksa)

Status Antrian:
a. Waiting - Menunggu dipanggil
b. Called - Sudah dipanggil
c. In Progress - Sedang diperiksa
d. Completed - Pemeriksaan selesai
e. Cancelled - Antrian dibatalkan

10. Hasil Diagnosis (Admin)
Menu Hasil Diagnosis pada panel admin digunakan untuk melihat seluruh riwayat
diagnosis yang telah dilakukan di klinik.
Langkah-langkah:
a. Login ke aplikasi sebagai admin.
b. Pilih menu Hasil Diagnosis pada sidebar.
c. Sistem menampilkan daftar diagnosis dalam tabel.
d. Lihat informasi diagnosis:
   - Tanggal diagnosis
   - Nama pasien
   - No. Rekam Medis
   - Hasil diagnosis
   - Status persetujuan (pending/approved/rejected)
e. Klik tombol Detail untuk melihat informasi lengkap diagnosis.

Status Persetujuan:
a. Pending - Menunggu persetujuan dokter
b. Approved - Disetujui oleh dokter
c. Rejected - Ditolak oleh dokter

11. Manajemen Penyakit
Fitur Manajemen Penyakit digunakan admin untuk mengelola data penyakit yang tersedia
dalam basis pengetahuan sistem pakar.
Langkah-langkah:
a. Login ke aplikasi sebagai admin.
b. Pilih menu Penyakit pada sidebar.
c. Sistem menampilkan daftar penyakit.
d. Pilih aksi yang diinginkan:
   1) Tambah Penyakit
   2) Edit Penyakit
   3) Hapus Penyakit

Fitur:
a. Melihat data - menampilkan daftar penyakit dalam tabel
b. Menambah data - menambahkan penyakit baru
c. Mengubah data - memperbarui data penyakit
d. Menghapus data - menghapus data penyakit

Data yang dikelola:
- Kode penyakit
- Nama penyakit
- Deskripsi
- Solusi & penanganan
- Pencegahan
- Gambar penyakit
- Status (aktif/nonaktif)

12. Manajemen Gejala
Fitur Manajemen Gejala digunakan admin untuk mengelola data gejala yang tersedia
dalam basis pengetahuan sistem pakar.
Langkah-langkah:
a. Login ke aplikasi sebagai admin.
b. Pilih menu Gejala pada sidebar.
c. Sistem menampilkan daftar gejala.
d. Pilih aksi yang diinginkan:
   1) Tambah Gejala
   2) Edit Gejala
   3) Hapus Gejala

Data yang dikelola:
- Kode gejala
- Nama gejala
- Deskripsi
- Status (aktif/nonaktif)

13. Manajemen Aturan (Rules)
Fitur Manajemen Aturan digunakan admin untuk mengelola aturan diagnosa yang
digunakan oleh sistem pakar dalam proses inferensi Forward Chaining.
Langkah-langkah:
a. Login ke aplikasi sebagai admin.
b. Pilih menu Aturan pada sidebar.
c. Sistem menampilkan daftar aturan diagnosa.
d. Pilih aksi yang diinginkan:
   1) Tambah Aturan
   2) Edit Aturan
   3) Hapus Aturan

Data yang dikelola:
- Kode aturan
- Deskripsi aturan
- Penyakit yang terhubung
- Gejala-gejala yang termasuk dalam aturan
- Status (aktif/nonaktif)

14. Laporan
Menu Laporan digunakan untuk melihat dan mengekspor data-data penting dari aplikasi
dalam bentuk laporan yang siap cetak.
Jenis laporan yang tersedia:
a. Laporan Bulanan - menampilkan statistik diagnosis dan pasien baru bulan ini
b. Laporan Status Approval - menampilkan status persetujuan diagnosis
c. Laporan Penyakit Paling Sering - menampilkan 5 penyakit dengan diagnosis terbanyak

Langkah-langkah:
a. Login ke aplikasi sebagai admin.
b. Pilih menu Laporan pada sidebar.
c. Lihat ringkasan statistik:
   - Diagnosis bulan ini
   - Pasien baru bulan ini
   - Status approval diagnosis
4. Lihat daftar 5 penyakit paling sering didiagnosis.
5. Cetak atau ekspor laporan sesuai kebutuhan.

15. Logout
Fitur Logout digunakan untuk mengakhiri sesi penggunaan aplikasi admin.
Langkah-langkah:
a. Klik menu dropdown profil pengguna pada pojok kanan atas.
b. Pilih opsi Logout.
c. Konfirmasi logout.
d. Sistem menghapus sesi pengguna.
e. Sistem kembali ke halaman Beranda publik.

Disklamir:
Hasil diagnosis dalam aplikasi ini bersifat informatif dan bukan merupakan diagnosis
medis resmi. Hasil diagnosis dihasilkan oleh sistem pakar berbasis aturan (Rule-Based
Expert System) menggunakan metode Forward Chaining. Konsultasikan dengan dokter
gigi untuk diagnosis dan penanganan yang resmi dan tepat.

Manual Book ini disusun sebagai panduan penggunaan Aplikasi Sistem Pakar Diagnosis
Penyakit Gigi & Mulut berbasis web DentalExpert. Dengan mengikuti langkah-langkah yang
telah dijelaskan, pengguna diharapkan dapat mengoperasikan seluruh fitur aplikasi dengan
mudah, mulai dari proses diagnosa publik, manajemen data pasien, manajemen antrian,
sampai dengan pembuatan laporan. Apabila di kemudian hari aplikasi mengalami
pengembangan, maka manual book ini dapat diperbarui sesuai dengan fitur yang ditambahkan.
