# DIAGRAM ALUR KERJA FORWARD CHAINING

## Definisi

Forward Chaining adalah metode inferensi dalam sistem pakar yang melakukan penalaran dari fakta (gejala) menuju kesimpulan (penyakit). Metode ini bekerja secara **data-driven**, dimulai dari data yang tersedia (gejala yang dipilih user) lalu mencocokkan dengan aturan (rules) untuk mencapai diagnosis.

> **Catatan aplikasi aktual (DentalExpert):** Knowledge base terdiri dari **14 penyakit** (P01–P14), **45 aturan** (R001–R045), dan **47 gejala** (G01–G47). Inferensi dijalankan oleh `modules/libraries/ExpertEngine.php`.

---

## Alur Kerja Forward Chaining

```
                              START
                                │
                                ▼
                   ┌─────────────────────────┐
                   │  User Memilih Gejala    │
                   │  (minimal 2 gejala)     │
                   └────────────┬────────────┘
                                │
                                ▼
                   ┌─────────────────────────┐
                   │  Input Anamnesis        │
                   │  (opsional)             │
                   └────────────┬────────────┘
                                │
                                ▼
                   ┌─────────────────────────────┐
                   │  Analisis Anamnesis         │
                   │  Ekstrak gejala dari teks   │
                   │  (keyword matching)         │
                   └────────────┬────────────────┘
                                │
                                ▼
                   ┌─────────────────────────────────┐
                   │  Validasi Kontradiksi Gejala    │
                   │  Cek apakah ada gejala yang     │
                   │  saling bertentangan            │
                   └────────────┬────────────────────┘
                                │
                                ▼
            ┌──────────────────────────────────────┐
            │      FORWARD CHAINING ENGINE         │
            │                                      │
            │  ┌────────────────────────────────┐   │
            │  │ Iterasi Setiap Rule (R001-R045)│   │
            │  └────────────┬───────────────────┘   │
            │               │                        │
            │               ▼                        │
            │  ┌────────────────────────────────┐   │
            │  │ Ambil gejala dari rule         │   │
            │  └────────────┬───────────────────┘   │
            │               │                        │
            │               ▼                        │
            │  ┌────────────────────────────────┐   │
            │  │ Cek: Apakah gejala MAYOR       │   │
            │  │ dari rule semuanya terpenuhi?  │───┼──► TIDAK → Skip Rule
            │  └────────────┬───────────────────┘   │
            │               │ YA                     │
            │               ▼                        │
            │  ┌────────────────────────────────┐   │
            │  │ Hitung Weighted Match:         │   │
            │  │ (Bobot cocok / Total bobot)    │   │
            │  │ × 100%                         │   │
            │  └────────────┬───────────────────┘   │
            │               │                        │
            │               ▼                        │
            │  ┌────────────────────────────────┐   │
            │  │ Cek Threshold Adaptif:         │   │
            │  │ - Rule 2 gejala  → ≥ 70%      │   │
            │  │ - Rule ≥3 gejala → ≥ 55%      │   │
            │  │ DAN Minimal 2 gejala cocok?    │───┼──► TIDAK → Skip Rule
            │  └────────────┬───────────────────┘   │
            │               │ YA                     │
            │               ▼                        │
            │  ┌────────────────────────────────┐   │
            │  │ Rule TERPENUHI!                │   │
            │  │ Tambahkan penyakit ke hasil    │   │
            │  └────────────┬───────────────────┘   │
            │               │                        │
            │               ▼                        │
            │  ┌────────────────────────────────┐   │
            │  │ Lanjut ke rule berikutnya      │   │
            │  └────────────┬───────────────────┘   │
            │               │                        │
            └───────────────┼────────────────────────┘
                            │
                            ▼
            ┌──────────────────────────────────────┐
            │  Filter Hasil dengan Kontradiksi     │
            │  Hapus penyakit dengan gejala yang   │
            │  saling kontradiktif                 │
            └────────────┬─────────────────────────┘
                            │
                            ▼
            ┌──────────────────────────────────────┐
            │  Urutkan Hasil:                      │
            │  1. Best Weighted Score (tertinggi)  │
            │  2. Match Count (terbanyak)          │
            │  3. Total Coverage (tertinggi)       │
            └────────────┬─────────────────────────┘
                            │
                            ▼
            ┌──────────────────────────────────────┐
            │  Tentukan:                           │
            │  - Diagnosis Utama (peringkat 1)     │
            │  - Diagnosis Banding (peringkat 2-5) │
            └────────────┬─────────────────────────┘
                            │
                            ▼
                   ┌─────────────────────────┐
                   │  TAMPILKAN HASIL        │
                   │  - Nama Penyakit        │
                   │  - Persentase Kecocokan │
                   │  - Deskripsi            │
                   │  - Solusi               │
                   │  - Pencegahan           │
                   │  - Aturan Terpenuhi     │
                   │  - Diagnosis Banding    │
                   └─────────────────────────┘
                            │
                            ▼
                   ┌─────────────────────────┐
                   │  Simpan ke Database     │
                   │  diagnosis_results      │
                   └─────────────────────────┘
                            │
                            ▼
                           END
```

---

## Detail Forward Chaining Matching Algorithm

### Weighted Match Calculation

```
For each rule:
    totalWeight = SUM(weight of all symptoms in rule)
    matchedWeight = SUM(weight of matched symptoms)
    matchPercentage = (matchedWeight / totalWeight) × 100%

Kondisi Rule Terpenuhi:
    1. ALL mayor symptoms MUST be matched
       (if rule has mayor symptoms)
    2. Threshold adaptif:
         - matchPercentage >= 70%  untuk rule 2 gejala
         - matchPercentage >= 55%  untuk rule >= 3 gejala
    3. matchedCount >= 2 (atau >= 1 jika totalSymptoms = 1)
```

> **Penjelasan threshold adaptif:** Rule dengan hanya 2 gejala menuntut
> kecocokan hampir sempurna (≥ 70%, secara efektif 2/2 = 100%) agar tidak
> terjadi *false positive*. Rule dengan ≥ 3 gejala cukup ≥ 55% (mis. 2/3
> ≈ 66,7% sudah dianggap kuat). Gejala MAYOR tetap wajib terpenuhi. Ini
> menekan *false-negative* tanpa menambah *false-positive* secara berarti.

### Contoh Perhitungan

**Rule R006 (Abses Gigi)** — deskripsi aktual: *"Abses - nyeri tekan + bengkak + demam"*

- G011 (Bibir tampak bengkak) - minor weight=1.0
- G019 (Gigi terasa sakit atau berdenyut) - minor weight=1.0
- G045 (Terjadi demam) - minor weight=1.0
- Total Weight = 3.0

**Skenario: User memilih G011 dan G019**
- matchedWeight = 1.0 + 1.0 = 2.0
- All mayor matched? YA (rule ini tidak punya gejala mayor)
- matchPercentage = (2.0 / 3.0) × 100% = 66,7%
- matchedCount = 2
- **Rule terpenuhi!** (66,7% ≥ threshold 55% untuk rule 3 gejala) → Diagnosis → Abses Gigi (P02)

**Rule R001 (Stomatitis)** — deskripsi aktual: *"Stomatitis - luka putih + nyeri + demam"*

- G001 (Luka oval/bulat putih/kuning dengan tepi merah) - **mayor** weight=1.5
- G031 (Luka nyeri saat tersentuh) - **mayor** weight=1.5
- G045 (Terjadi demam) - minor weight=1.0
- Total Weight = 4.0

**Skenario: User memilih G045 dan G019 saja**
- All mayor matched? TIDAK (G001 dan G031 tidak terpenuhi)
- **Rule langsung di-skip** (gejala mayor wajib).

---

## Data Flow Diagram

```
┌──────────┐    ┌──────────┐    ┌──────────┐
│ Database │───►│ Expert   │───►│ Session  │
│ (MySQL)  │    │ Engine   │    │ (PHP)    │
└──────────┘    └──────────┘    └──────────┘
     │               ▲               │
     │               │               │
     ▼               │               ▼
┌──────────┐    ┌──────────┐    ┌──────────┐
│ Symptoms │    │ Diagnose │    │ Result   │
│ Rules    │    │ .php     │    │ .php     │
│ Diseases │    │ (Form)   │    │ (View)   │
└──────────┘    └──────────┘    └──────────┘
```

### Komponen Utama Forward Chaining:

1. **Knowledge Base** (Database `klinik_gigi`):
   - Tabel `diseases` - 14 penyakit (P01–P14)
   - Tabel `symptoms` - 47 gejala (G01–G47) dengan bobot & tipe
   - Tabel `rules` - 45 aturan diagnosa (R001–R045)
   - Tabel `rule_symptoms` - Relasi aturan ke gejala
   - Tabel `symptom_contradictions` - Pasangan gejala yang saling kontradiktif

2. **Inference Engine** (`modules/libraries/ExpertEngine.php`):
   - `loadKnowledgeBase()` - Memuat basis pengetahuan
   - `diagnose()` - Proses Forward Chaining utama
   - `analyzeAnamnesis()` - Ekstraksi gejala dari teks anamnesis

3. **Working Memory** (Session / `diagnosis_results`):
   - Menyimpan gejala yang dipilih user
   - Menyimpan hasil diagnosis sementara
   - Menyimpan informasi pasien

### Decision Matrix

```
                ┌─────────────────────────────────┐
                │      Kondisi Rule Match         │
                ├─────────────┬───────────────────┤
                │ Gejala Mayor│ ALL must match    │
                ├─────────────┼───────────────────┤
                │ Threshold   │ 70% (2 gjl) /     │
                │             │ 55% (≥3 gjl)      │
                ├─────────────┼───────────────────┤
                │ Min Match   │ ≥ 2 gejala        │
                ├─────────────┼───────────────────┤
                │ Kontradiksi │ Jika ada → hapus  │
                └─────────────┴───────────────────┘
```
