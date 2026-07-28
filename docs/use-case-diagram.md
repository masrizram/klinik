# USE CASE DIAGRAM - Sistem Pakar Diagnosis Penyakit Gigi & Mulut

## Aktor

1. **Pengunjung (Pasien)** - User yang belum login, dapat mengakses fitur publik
2. **Admin/Dokter** - User yang sudah login, dapat mengelola sistem

---

## Use Case: Pengunjung (Tanpa Login)

```
┌─────────────────────────────────────────────────────┐
│                  SISTEM PAKAR GIGI                   │
│                                                      │
│  ┌──────────────────────────────────────────────┐   │
│  │              PENGUNJUNG (GUEST)               │   │
│  └──────────────────────────────────────────────┘   │
│         │          │           │                    │
│         ▼          ▼           ▼                    │
│  ┌──────────┐ ┌────────┐ ┌──────────┐              │
│  │ Diagnosis│ │Edukasi │ │  Login   │              │
│  │ Penyakit │ │Penyakit│ │  Admin   │              │
│  └────┬─────┘ └────────┘ └──────────┘              │
│       │                                             │
│       ▼                                             │
│  ┌──────────┐                                       │
│  │  Pilih   │                                       │
│  │  Gejala  │──► Forward Chaining Engine            │
│  └────┬─────┘                                       │
│       ▼                                             │
│  ┌──────────┐                                       │
│  │  Lihat   │                                       │
│  │  Hasil   │                                       │
│  │Diagnosis │                                       │
│  └────┬─────┘                                       │
│       │                                             │
│       ▼                                             │
│  ┌──────────┐                                       │
│  │  Beri    │                                       │
│  │ Feedback │                                       │
│  └──────────┘                                       │
└─────────────────────────────────────────────────────┘
```

### Detail Use Case Pengunjung:

| Use Case | Deskripsi | Prekondisi | Postkondisi |
|----------|-----------|------------|-------------|
| **Diagnosis Penyakit** | Memilih gejala dan mendapatkan hasil diagnosis | Tidak ada | Hasil diagnosis ditampilkan |
| **Pilih Gejala** | Memilih minimal 2 gejala dari daftar | Membuka halaman diagnosis | Gejala terseleksi |
| **Lihat Hasil Diagnosis** | Melihat hasil diagnosis utama & banding | Proses diagnosis selesai | Informasi penyakit, solusi, pencegahan |
| **Beri Feedback** | Memberikan rating dan komentar | Diagnosis selesai | Feedback tersimpan |
| **Edukasi Penyakit** | Melihat informasi penyakit gigi | Tidak ada | Informasi penyakit ditampilkan |
| **Login Admin** | Masuk ke panel administrasi | Tidak ada | Redirect ke dashboard admin |

---

## Use Case: Admin/Dokter (Login)

```
┌─────────────────────────────────────────────────────────────┐
│                      SISTEM PAKAR GIGI                       │
│                                                              │
│  ┌──────────────────────────────────────────────────────┐   │
│  │                 ADMIN / DOKTER                        │   │
│  └──────────────────────────────────────────────────────┘   │
│     │     │     │     │     │     │     │     │            │
│     ▼     ▼     ▼     ▼     ▼     ▼     ▼     ▼            │
│  ┌───┐ ┌───┐ ┌───┐ ┌───┐ ┌───┐ ┌───┐ ┌───┐ ┌───┐        │
│  │ D │ │ M │ │ M │ │ M │ │ M │ │ M │ │ L │ │ L │        │
│  │ a │ │ a │ │ a │ │ a │ │ a │ │ a │ │ a │ │ o │        │
│  │ s │ │ n │ │ n │ │ n │ │ n │ │ n │ │ p │ │ g │        │
│  │ h │ │ a │ │ a │ │ a │ │ a │ │ a │ │ o │ │ o │        │
│  │ b │ │ j │ │ j │ │ j │ │ j │ │ j │ │ r │ │ u │        │
│  │ o │ │ e │ │ e │ │ e │ │ e │ │ e │ │ a │ │ t │        │
│  │ a │ │ m │ │ m │ │ m │ │ m │ │ m │ │ n │ │   │        │
│  │ r │ │ e │ │ e │ │ e │ │ e │ │ e │ │   │ │   │        │
│  │ d │ │ n │ │ n │ │ n │ │ n │ │ n │ │   │ │   │        │
│  │   │ │   │ │   │ │   │ │   │ │   │ │   │ │   │        │
│  │   │ │ P │ │ G │ │ A │ │ P │ │ R │ │   │ │   │        │
│  │   │ │ a │ │ e │ │ t │ │ e │ │ u │ │   │ │   │        │
│  │   │ │ s │ │ j │ │ u │ │ n │ │ l │ │   │ │   │        │
│  │   │ │ i │ │ a │ │ r │ │ y │ │ e │ │   │ │   │        │
│  │   │ │ e │ │ l │ │ a │ │ a │ │ s │ │   │ │   │        │
│  │   │ │ n │ │ a │ │ n │ │ k │ │   │ │   │ │   │        │
│  │   │ │   │ │   │ │   │ │ i │ │   │ │   │ │   │        │
│  │   │ │   │ │   │ │   │ │ t │ │   │ │   │ │   │        │
│  │   │ │   │ │   │ │   │ │   │ │   │ │   │ │   │        │
│  └───┘ └───┘ └───┘ └───┘ └───┘ └───┘ └───┘ └───┘        │
└─────────────────────────────────────────────────────────────┘
```

### Detail Use Case Admin:

| Use Case | Deskripsi | CRUD |
|----------|-----------|------|
| **Dashboard** | Melihat statistik dan grafik | Read |
| **Manajemen Pasien** | Mengelola data pasien | Create, Read, Update, Delete |
| **Manajemen Gejala** | Mengelola data gejala | Create, Read, Update, Delete |
| **Manajemen Aturan** | Mengelola aturan diagnosa | Create, Read, Update, Delete |
| **Manajemen Penyakit** | Mengelola data penyakit | Create, Read, Update, Delete |
| **Manajemen Antrian** | Mengelola antrian pasien | Read, Update (status) |
| **Laporan** | Melihat dan mengekspor laporan | Read |
| **Logout** | Mengakhiri sesi admin | - |

---

## Relasi Use Case

```
┌─────────────────┐       ┌─────────────────┐
│   PENGUNJUNG    │       │  ADMIN/DOCTOR   │
│                 │       │                 │
│ - Diagnosis     │       │ - Dashboard     │
│ - Edukasi       │       │ - CRUD Pasien   │
│ - Login         │──────►│ - CRUD Gejala   │
│ - Feedback      │       │ - CRUD Aturan   │
└─────────────────┘       │ - CRUD Penyakit │
                          │ - Antrian       │
                          │ - Laporan       │
                          │ - Logout        │
                          └─────────────────┘
```

### Include Relationships:
- **Diagnosis** → *include* → **Forward Chaining Engine**
- **Laporan** → *include* → **Export (CSV/PDF)**
- **Manajemen Aturan** → *include* → **Validasi Rule**

### Extend Relationships:
- **Diagnosis** → *extend* → **Feedback** (opsional setelah diagnosis)
- **Manajemen Pasien** → *extend* → **Cetak Data Pasien**