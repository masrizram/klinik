# POHON ATURAN (RULE TREE) METODE FORWARD CHAINING

## Struktur Pohon Aturan

Pohon aturan merepresentasikan hubungan hierarki antara gejala (fakta) menuju penyakit
(kesimpulan) menggunakan metode Forward Chaining. Setiap cabang adalah aturan (rule) yang
menghubungkan satu set gejala dengan satu penyakit.

> **Data aktual (DentalExpert / `klinik_gigi.sql`):** 14 penyakit (P01–P14),
> 45 aturan (R001–R045), 47 gejala (G01–G47). Gejala mayor (weight 1.5) hanya 6:
> G01, G06, G31, G42, G43, G44.

---

## Rule Tree Utama (14 Penyakit)

```
                                       FAKTA AWAL (GEJALA)
                                              │
        ┌──────────────┬──────────────┬──────────────┬──────────────────┐
        ▼              ▼              ▼              ▼                  ▼
   ┌─────────┐   ┌─────────┐    ┌─────────┐    ┌─────────┐       ┌─────────┐
   │ MULUT   │   │ GIGI    │    │ GUSI    │    │ BIBIR   │       │ LIDAH   │
   │ (luka)  │   │ (lubang,│    │ (berdar.│    │ (pecah, │       │ (retak, │
   │         │   │  nyeri) │    │  bengkak)│   │  bengkak)│      │  nyeri) │
   └────┬────┘   └────┬────┘    └────┬────┘    └────┬────┘       └────┬────┘
        │              │              │              │                 │
        ▼              ▼              ▼              ▼                 ▼
   R001-R004      R009-R012      R020-R022      R028-R033         R043-R045
   R023-R025      R005-R008      R016-R019      R031-R033         (Glositis)
   R013-R015      R026-R027      R034-R039
   R040-R042      (Karies,       (Periodontitis, (Maloklusi,
                  Abses,         Gingivitis,     Persistensi,
                  Abrasi,        Halitosis,      Cheilitis)
                  Sensitif)      Kanker Mulut)
        │              │              │              │                 │
        ▼              ▼              ▼              ▼                 ▼
   P01 Stomatitis  P03 Karies    P06 Gingivitis  P09 Herpes        P14 Glositis
   P02 Abses       P08 Abrasi    P05 Periodont.  P10 Cheilitis
   P04 Halitosis   P13 Sensitif  P07 Kanker      P11 Maloklusi
   P12 Persistensi
```

---

## Detail Rule Tree per Penyakit (14 Penyakit)

### 1. STOMATITIS / SARIAWAN (P01)
```
   G01 (Luka oval putih/kuning, tepi merah) [MAYOR] ──┬── G31 (Luka nyeri saat tersentuh) [MAYOR] ──┐
                                                       │                                          │
        R001: G01+G31+G45        R002: G01+G40        R003: G01+G33         R004: G01+G31+G12
        (luka+nyeri+demam)       (luka+menelan)        (luka+KGB)           (luka+nyeri+perih)
                                  └────────────────────────────────────────────┘
                                                        ▼
                                                   P01 STOMATITIS
```

### 2. ABSES GIGI (P02)
```
   G44 (Nanah antara gigi & gusi) [MAYOR]
        │
        ├── R005: G04+G44+G45  (benjolan+nanah+demam)
        ├── R006: G11+G19+G45  (bengkak bibir+nyeri+demam)
        ├── R007: G02+G19+G44  (bau+nyeri+nanah)
        └── R008: G03+G11+G19  (bau+ bengkak+nyeri)
                            │
                            ▼
                       P02 ABSES GIGI
```

### 3. KARIES / GIGI BERLUBANG (P03)
```
   G42 (Terdapat lubang pada gigi) [MAYOR]
        │
        ├── R009: G18+G42+G47  (nyeri+lubang+bercak)
        ├── R010: G19+G42+G47  (sakit+lubang+bercak)
        ├── R011: G38+G42      (ngunyah+lubang)
        └── R012: G03+G18+G42  (bau+nyeri+lubang)
                            │
                            ▼
                      P03 KARIES (GIGI BERLUBANG)
```

### 4. HALITOSIS / BAU MULUT (P04)
```
   R013: G02+G23  (bau+gusi berdarah)
   R014: G03+G27  (bau papila hilang)
   R015: G02+G06+G24  (bau+bercak+gusi merah bengkak)
                            │
                            ▼
                      P04 HALITOSIS (BAU MULUT)
```

### 5. PERIODONTITIS (P05)
```
   G44 (Nanah) [MAYOR]  (pada R016)
        │
        ├── R016: G15+G24+G44  (goyang+merah+bengkak+nanah)
        ├── R017: G02+G15+G26  (bau+goyang+gusi turun)
        ├── R018: G15+G41      (goyang+cekungan V)
        └── R019: G15+G33      (goyang+KGB membesar)
                            │
                            ▼
                      P05 PERIODONTITIS
```

### 6. GINGIVITIS / RADANG GUSI (P06)
```
   R020: G23+G24  (mudah berdarah+merah bengkak)
   R021: G22+G24  (meradang+merah bengkak)
   R022: G24+G25  (merah bengkak+nyeri)
                            │
                            ▼
                      P06 GINGIVITIS (RADANG GUSI)
```

### 7. KANKER MULUT (P07)
```
   G31 (Luka nyeri saat tersentuh) [MAYOR]  /  G06 (Bercak merah/putih) [MAYOR]  /  G43 (Luka melepuh) [MAYOR]
        │
        ├── R023: G04+G31  (benjolan+luka nyeri)
        ├── R024: G06+G30  (bercak+lidah nyeri)
        └── R025: G33+G43  (KGB+lepuh)
                            │
                            ▼
                      P07 KANKER MULUT
```

### 8. ABRASI GIGI (P08)
```
   R026: G05+G18  (terkikis+nyeri)
   R027: G19+G34  (nyeri+permukaan berubah bentuk)
                            │
                            ▼
                      P08 ABRASI GIGI
```

### 9. HERPES LABIALIS (P09)
```
   G43 (Luka melepuh di sekitar bibir) [MAYOR]
        │
        ├── R028: G12+G43+G45  (perih+lepuh+demam)
        ├── R029: G29+G43      (gatal+lepuh)
        └── R030: G30+G43      (lidah nyeri+lepuh)
                            │
                            ▼
                      P09 HERPES LABIALIS
```

### 10. CHEILITIS (P10)
```
   R031: G08+G10  (kering+pecah-pecah)
   R032: G11+G12  (bengkak+perih)
   R033: G09+G29  (mudah berdarah+gatal)
                            │
                            ▼
                      P10 CHEILITIS
```

### 11. MALOKLUSI (P11)
```
   R034: G13+G16  (berantakan+renggang)
   R035: G20+G38  (tonggos+sakit ngunyah)
   R036: G13       (berantakan)
                            │
                            ▼
                      P11 MALOKLUSI
```

### 12. PERSISTENSI GIGI SULUNG (P12)
```
   G17 (Gigi sulung tak kunjung tanggal)
        │
        ├── R037: G17
        ├── R038: G17+G21  (sulung+gingsul)
        └── R039: G17+G21
                            │
                            ▼
                      P12 PERSISTENSI GIGI SULUNG
```

### 13. GIGI SENSITIF (P13)
```
   R040: G03+G18+G47  (bau+nyeri+bercak)
   R041: G07+G08+G18  (kesemutan+kering+nyeri)
   R042: G19+G41      (nyeri+cekungan V)
                            │
                            ▼
                      P13 GIGI SENSITIF
```

### 14. GLOSITIS (P14)
```
   G35 (Perubahan warna lidah)  /  G30 (Lidah nyeri)
        │
        ├── R043: G28+G30+G35  (retak+nyeri+warna)
        ├── R044: G12+G35      (perih+warna)
        └── R045: G30+G35      (nyeri+warna)
                            │
                            ▼
                      P14 GLOSITIS
```

---

## Daftar Lengkap Aturan (Rules) - Rule Base Aktual

| Rule ID | Penyakit (Kode) | Gejala (kode) | Total | Gejala Mayor |
|---------|-----------------|---------------|-------|--------------|
| R001–R004 | Stomatitis (P01) | G01+G31+G45, G01+G40, G01+G33, G01+G31+G12 | 2–3 | G01, G31 |
| R005–R008 | Abses Gigi (P02) | G04+G44+G45, G11+G19+G45, G02+G19+G44, G03+G11+G19 | 3 | G44 |
| R009–R012 | Karies (P03) | G18+G42+G47, G19+G42+G47, G38+G42, G03+G18+G42 | 2–3 | G42 |
| R013–R015 | Halitosis (P04) | G02+G23, G03+G27, G02+G06+G24 | 2–3 | G06 |
| R016–R019 | Periodontitis (P05) | G15+G24+G44, G02+G15+G26, G15+G41, G15+G33 | 2–3 | G44 |
| R020–R022 | Gingivitis (P06) | G23+G24, G22+G24, G24+G25 | 2 | - |
| R023–R025 | Kanker Mulut (P07) | G04+G31, G06+G30, G33+G43 | 2 | G31, G06, G43 |
| R026–R027 | Abrasi Gigi (P08) | G05+G18, G19+G34 | 2 | - |
| R028–R030 | Herpes Labialis (P09) | G12+G43+G45, G29+G43, G30+G43 | 2–3 | G43 |
| R031–R033 | Cheilitis (P10) | G08+G10, G11+G12, G09+G29 | 2 | - |
| R034–R036 | Maloklusi (P11) | G13+G16, G20+G38, G13 | 1–2 | - |
| R037–R039 | Persistensi Gigi Sulung (P12) | G17, G17+G21, G17+G21 | 1–2 | - |
| R040–R042 | Gigi Sensitif (P13) | G03+G18+G47, G07+G08+G18, G19+G41 | 2–3 | - |
| R043–R045 | Glositis (P14) | G28+G30+G35, G12+G35, G30+G35 | 2–3 | - |

> **Total:** 45 aturan (R001–R045) yang menghubungkan 47 gejala ke 14 penyakit.

---

## Struktur Rule di Database

```
┌─────────────────────────────────────────────────────────┐
│                        RULES                             │
├────────────┬────────────────────────────────────────────┤
│    id      │ INT PRIMARY KEY AUTO_INCREMENT              │
│ rule_code  │ VARCHAR(20) UNIQUE (R001, R002, ...)       │
│ disease_id │ INT FOREIGN KEY → diseases(id)             │
│ description│ TEXT (Deskripsi aturan)                     │
│ is_active  │ TINYINT(1) DEFAULT 1                        │
│ created_at │ TIMESTAMP                                   │
└────────────┴────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                     RULE_SYMPTOMS                        │
├────────────┬────────────────────────────────────────────┤
│    id      │ INT PRIMARY KEY AUTO_INCREMENT              │
│  rule_id   │ INT FOREIGN KEY → rules(id) ON DELETE CASCADE│
│ symptom_id │ INT FOREIGN KEY → symptoms(id)             │
│ UNIQUE KEY │ (rule_id, symptom_id)                       │
└────────────┴────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                 SYMPTOM_CONTRADICTIONS                   │
├────────────┬────────────────────────────────────────────┤
│    id      │ INT PRIMARY KEY AUTO_INCREMENT              │
│ symptom_id_a│ INT FOREIGN KEY → symptoms(id)            │
│ symptom_id_b│ INT FOREIGN KEY → symptoms(id)            │
│ reason     │ TEXT (Alasan kontradiksi)                   │
│ created_at │ TIMESTAMP                                   │
└────────────┴────────────────────────────────────────────┘
```

### Contoh Data Rule:

```
Rule R006 (Abses Gigi):
  IF G011 (Bibir tampak bengkak) = true          [weight=1.0]
  AND G019 (Gigi terasa sakit/berdenyut) = true  [weight=1.0]
  AND G045 (Terjadi demam) = true                [weight=1.0]
  THEN Diagnosa = Abses Gigi (P02)
  (Threshold 55% → 3/3 = 100% terpenuhi)

Rule R001 (Stomatitis):
  IF G001 (Luka oval putih/kuning, tepi merah) = true [MAYOR weight=1.5]
  AND G031 (Luka nyeri saat tersentuh) = true        [MAYOR weight=1.5]
  AND G045 (Terjadi demam) = true                    [weight=1.0]
  THEN Diagnosa = Stomatitis (P01)
  (Gejala MAYOR wajib → jika G001/G031 tidak dipilih, rule di-skip)
```

---

## Logika Inferensi Forward Chaining

```
  FAKTA (Gejala terpilih + hasil anamnesis)
         │
         ▼
  COCOKKAN dengan IF bagian dari setiap Rule (R001–R045)
         │
         ├── Jika gejala MAYOR tidak lengkap → Skip Rule
         ├── Jika match% ≥ threshold (70%/55%) DAN ≥2 cocok → THEN aktif
         │
         └── Jika tidak memenuhi → Skip Rule
         │
         ▼
  TAMBAHKAN fakta baru (penyakit) ke Working Memory
         │
         ▼
  ULANGI sampai semua rule (45) diperiksa
         │
         ▼
  FILTER kontradiksi antar gejala yang cocok
         │
         ▼
  URUTKAN: weighted score → match count → coverage
         │
         ▼
  HASIL: Diagnosis Utama + Diagnosis Banding (hingga 5)
```
