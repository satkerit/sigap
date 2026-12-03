# BLUEPRINT SISTEM INFORMASI GERAK AKSI PENYELESAIAN PEMBIAYAAN BERMASALAH (SIGAP-BPRS)
## Edisi Arsitektur: Fullstack Laravel 13 (Latest Stable Stack)

**Versi Dokumen:** 3.0 (Latest Stable Stack Edition)  
**Tanggal:** 2 Desember 2026  
**Target Pengguna:** Divisi Legal Corporate, Pimpinan Cabang, Komite Pembiayaan, & Direksi BPRS  

---

## 1. Product Requirements Document (PRD)

### 1.1 Latar Belakang & Tujuan
Dalam operasional Bank Pembiayaan Rakyat Syariah (BPRS), penyelesaian pembiayaan bermasalah memerlukan pengawasan ketat, terstruktur, dan dapat dipertanggungjawabkan (*auditable*). Sistem **SIGAP-BPRS** dirancang berbasis **Fullstack Laravel 13** sebagai platform terpusat bagi divisi **Legal Corporate** untuk memonitoring gerak aksi penyelesaian di seluruh kantor cabang sekaligus menjadi tolok ukur penilaian kinerja (*Key Performance Indicator* / KPI).

### 1.2 Ruang Lingkup Portofolio Pembiayaan
Sistem mengelola data pembiayaan bermasalah dari seluruh kantor cabang BPRS dengan klasifikasi awal:
1. **Kolektibilitas 5 (Macet):** Pembiayaan aktif di neraca (*on-balance sheet*) dengan tunggakan > 180 hari.
2. **Write-Off (WO / Hapus Buku):** Pembiayaan macet yang telah dihapusbukukan (*off-balance sheet*) namun hak tagih bank tetap melekat.
3. **AYDA (Agunan Yang Diambil Alih):** Aset jaminan nasabah yang telah dibeli/diambil alih BPRS dan sedang dalam proses pemasaran maupun penjualan.

### 1.3 Jalur & Tahapan Gerak Aksi Penyelesaian
Setiap akun pembiayaan dapat diarahkan ke satu atau kombinasi jalur berikut, dengan pencatatan kronologis (*audit trail*) di setiap tahapannya:

#### A. Jalur Internal (Non-Litigasi)
* **Penagihan & Negosiasi Intensif:** Kunjungan lapangan (*field visit*), berita acara negosiasi, surat pernyataan kesanggupan bayar.
* **Penerbitan Somasi:** Somasi 1, Somasi 2, hingga Somasi 3 / Peringatan Terakhir (pencatatan tanggal kirim, nomor resi, dan tanda terima).
* **Penjualan Jaminan Sukarela / Di Bawah Tangan:** Pemasaran agunan bersama nasabah, negosiasi harga, hingga akad jual beli.
* **Eksekusi Lelang Hak Tanggungan (KPKNL):** Pendaftaran lelang, pengumuman lelang, pelaksanaan lelang, hingga risalah lelang.
* **Pengelolaan & Penjualan AYDA:** Penilaian ulang (*appraisal*), pemeliharaan aset, pemasaran, hingga penjualan/pencairan AYDA.

#### B. Jalur Gugatan (Litigasi - Pengadilan Agama / Umum)
* **Gugatan Sederhana:** Pendaftaran gugatan, panggilan sidang (*relaas*), mediasi, pembuktian, putusan, hingga teguran eksekusi (*aanmaning*).
* **Gugatan Umum (Wanprestasi):** Pendaftaran perkara, sidang pertama, replik, duplik, pembuktian, kesimpulan, putusan tingkat pertama, upaya hukum (Banding/Kasasi), hingga eksekusi putusan.

#### C. Jalur Penyehatan (Restrukturisasi: Macet Menjadi Lancar)
* **Skema 3R (Rescheduling, Reconditioning, Restructuring):** Pembaruan akad/jadwal angsuran sesuai ketentuan syariah dan OJK, dilanjutkan dengan masa pemantauan pembayaran angsuran (*probation*) hingga status kolektibilitas resmi naik kembali menjadi **Lancar (Kol 1)**.

### 1.4 Status Akhir Penyelesaian (Closed Case)
Kasus dinyatakan selesai (*Closed*) apabila mencapai salah satu status akhir berikut:
1. **Lunas Penuh (Full Recovery):** Seluruh kewajiban pokok, margin/bagi hasil, dan biaya tertagih 100%.
2. **Pelunasan dengan Sisa Cut-Loss (Haircut):** Penyelesaian melalui keringanan/diskon kewajiban atas persetujuan komite/direksi, dengan pencatatan nominal *recovery* dan nominal sisa *cut-loss*.
3. **Kembali Lancar (Upgraded to Kol 1):** Khusus jalur penyehatan, pembiayaan dinyatakan lancar kembali setelah memenuhi masa pemantauan angsuran sesuai regulasi OJK.

### 1.5 Hak Akses Pengguna (Role-Based Access Control)
| Role | Hak Akses & Wewenang |
| :--- | :--- |
| **Legal Corporate (Officer)** | Input progres tahapan gerak aksi, unggah bukti dokumen, pembaruan jadwal sidang/somasi, pengajuan penutupan kasus. |
| **Head of Legal / Supervisor** | Monitoring seluruh cabang, *assign* PIC Legal ke kasus, *approval* perubahan jalur penyelesaian & *approval* penutupan kasus, evaluasi KPI tim. |
| **Pimpinan Cabang (Pincab)** | Memantau progres seluruh kasus khusus di wilayah cabangnya dan memberikan catatan koordinasi cabang. |
| **Direksi / Komite Pembiayaan** | Melihat *Executive Dashboard* (Recovery, Aging, Kinerja Legal per Cabang) dan memberikan persetujuan (*approval*) penyelesaian *cut-loss*. |
| **Super Admin / IT** | Manajemen pengguna, master data cabang, dan penjadwalan sinkronisasi data dari *Core Banking System* (CBS). |

---

## 2. Alur Proses Bisnis (Business Process Flow)

```mermaid
flowchart TD
    A[Sync Data CBS: Kol 5 / Write Off / AYDA] --> B[Registrasi Kasus & Assign PIC Legal]
    B --> C{Pilih Jalur Penyelesaian}
    
    C -->|Internal| D1[Somasi / Jual Jaminan / Lelang / Jual AYDA]
    C -->|Litigasi| D2[Gugatan Sederhana / Gugatan Umum]
    C -->|Penyehatan| D3[Akad Restrukturisasi / Penyehatan]
    
    D1 --> E[Input Log Tahapan + Upload Bukti + Set Jadwal Berikutnya]
    D2 --> E
    D3 --> E
    
    E --> F{Apakah Sudah Mencapai Hasil Akhir?}
    F -->|Belum| E
    F -->|Ya - Pembayaran| G{Cek Nilai Pembayaran}
    F -->|Ya - Angsuran Lancar| H[Masa Pemantauan Probation 3 Bulan]
    
    G -->|100% Kewajiban| I1[Status: LUNAS PENUH]
    G -->|< 100% + Approval Komite| I2[Status: PELUNASAN DENGAN SISA CUT-LOSS]
    H -->|Lancar Berturut-turut| I3[Status: KEMBALI LANCAR / KOL 1]
    
    I1 --> J[Hitung Realisasi KPI Legal & Tutup Kasus]
    I2 --> J
    I3 --> J
```

---

## 3. Arsitektur Sistem (Fullstack Laravel 13)

Sistem dirancang menggunakan pola **Monolithic Modular** berbasis **Laravel 13** dan **Livewire 4**, memanfaatkan fitur-fitur terbaru ekosistem Laravel untuk performa tinggi, keamanan ketat (*origin-aware CSRF protection* & *Passkey/2FA authentication*), serta kemudahan deployment di server internal (*on-premise*) BPRS.

```
+-------------------------------------------------------------------+
|                        CLIENT BROWSER                             |
|       Desktop Web (Kantor Pusat/Cabang) & Mobile Browser          |
+---------------------------------+---------------------------------+
                                  | HTTPS (PreventRequestForgery / 2FA)
+---------------------------------v---------------------------------+
|                     WEB SERVER (Nginx / FrankenPHP)               |
+---------------------------------+---------------------------------+
                                  | PHP 8.5 Runtime
+---------------------------------v---------------------------------+
|                   LARAVEL 13 FULLSTACK APPLICATION                |
|                                                                   |
|  +-----------------------+  +----------------------------------+  |
|  |   Presentation Layer  |  |        Domain / Service Layer    |  |
|  |  - Livewire 4.4       |  |  - CaseManagementService         |  |
|  |  - Alpine.js 3.16     |  |  - ActionTimelineService         |  |
|  |  - Tailwind CSS 4.3   |  |  - SettlementCalculatorService   |  |
|  +-----------------------+  |  - LegalKpiService               |  |
|                             +----------------------------------+  |
|  +-----------------------+  +----------------------------------+  |
|  |   Security & Auth     |  |      Background & Scheduler      |  |
|  |  - Laravel Fortify    |  |  - Laravel Scheduler (Cron)      |  |
|  |  - Spatie Permission  |  |  - Queue::route() (Redis)        |  |
|  |  - Spatie Activitylog |  |  - SLA & Sidang Reminder         |  |
|  +-----------------------+  +----------------------------------+  |
+--------+------------------------+------------------------+--------+
         |                        |                        |
         v                        v                        v
+-----------------+     +-------------------+     +-----------------+
|  PostgreSQL 19  |     |  Laravel Storage  |     |  Core Banking   |
|  (Database &    |     |  (Private Disk /  |     |  System (CBS)   |
|   Audit Logs)   |     |   MinIO S3)       |     |  (ETL / CSV /   |
|                 |     |  Dokumen Legal    |     |   DB Link)      |
+-----------------+     +-------------------+     +-----------------+
```

### Struktur Direktori Modular Laravel 13 (`app/`)
```text
app/
├── Console/Commands/
│   ├── SyncCbsPortfolioCommand.php      # Tarik data Kol 5, WO, AYDA dari CBS
│   └── SendSlaReminderCommand.php       # Kirim notifikasi H-3 sidang / jatuh tempo somasi
├── Enums/
│   ├── PortfolioCategoryEnum.php        # KOL_5, WRITE_OFF, AYDA
│   ├── ResolutionCategoryEnum.php       # INTERNAL, LITIGASI, PENYEHATAN
│   ├── ResolutionMethodEnum.php         # SOMASI, JUAL_JAMINAN, LELANG, GUGATAN_SEDERHANA, GUGATAN_UMUM, RESTRUKTURISASI
│   └── SettlementOutcomeEnum.php        # LUNAS_PENUH, PELUNASAN_CUTLOSS, KEMBALI_LANCAR
├── Http/Controllers/
│   ├── DashboardController.php          # KPI Legal & Executive Summary
│   ├── FinancingCaseController.php      # Master kasus & penugasan PIC
│   ├── PrivateDocumentController.php    # Signed URL streaming untuk berkas legal
│   └── ReportController.php             # Ekspor laporan Excel & PDF
├── Livewire/
│   ├── Cases/
│   │   ├── CaseTable.php                # Tabel filter interaktif (Cabang, Status, PIC)
│   │   ├── ActionTimeline.php           # Komponen timeline kronologis gerak aksi
│   │   └── AddActionModal.php           # Form tambah tahapan & upload dokumen bukti
│   ├── Forms/
│   │   ├── ActionLogForm.php            # Livewire 4 Form Object untuk validasi tahap
│   │   └── SettlementForm.php           # Livewire 4 Form Object untuk penutupan kasus
│   └── Probation/
│       └── ProbationMonitor.php         # Pemantauan angsuran kasus restrukturisasi
├── Models/
│   ├── Branch.php
│   ├── User.php
│   ├── FinancingCase.php
│   ├── Collateral.php
│   ├── ResolutionStrategy.php
│   ├── ActionLog.php
│   ├── ActionDocument.php
│   └── CaseSettlement.php
└── Services/
    ├── SettlementCalculatorService.php  # Hitung recovery, cut-loss, dan proporsi pokok/margin
    └── LegalKpiService.php              # Kalkulasi skor kinerja per PIC Legal & Cabang
```

---

## 4. Perancangan Database (ERD & Migrasi Laravel)

### 4.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    BRANCHES ||--o{ USERS : memiliki
    BRANCHES ||--o{ FINANCING_CASES : mencatat
    USERS ||--o{ FINANCING_CASES : menangani
    FINANCING_CASES ||--o{ COLLATERALS : memiliki
    FINANCING_CASES ||--o{ RESOLUTION_STRATEGIES : menempuh
    RESOLUTION_STRATEGIES ||--o{ ACTION_LOGS : merekam
    ACTION_LOGS ||--o{ ACTION_DOCUMENTS : melampirkan
    FINANCING_CASES ||--o| CASE_SETTLEMENTS : ditutup_dengan

    BRANCHES {
        bigint id PK
        string code UK
        string name
    }
    USERS {
        bigint id PK
        bigint branch_id FK
        string name
        string email UK
        string password
    }
    FINANCING_CASES {
        bigint id PK
        string account_number UK
        string debtor_name
        bigint branch_id FK
        bigint pic_legal_id FK
        string akad_type
        string initial_category
        decimal os_pokok
        decimal os_margin
        decimal total_obligation
        string status
    }
    COLLATERALS {
        bigint id PK
        bigint financing_case_id FK
        string type
        string certificate_no
        decimal market_value
        decimal liquidation_value
        boolean is_ayda
    }
    RESOLUTION_STRATEGIES {
        bigint id PK
        bigint financing_case_id FK
        string category
        string method
        string court_case_no
        string status
        date started_at
    }
    ACTION_LOGS {
        bigint id PK
        bigint resolution_strategy_id FK
        bigint created_by FK
        string stage_code
        string stage_title
        text description
        date action_date
        date next_action_date
        decimal legal_cost
    }
    ACTION_DOCUMENTS {
        bigint id PK
        bigint action_log_id FK
        string doc_type
        string file_name
        string file_path
    }
    CASE_SETTLEMENTS {
        bigint id PK
        bigint financing_case_id FK
        string outcome_type
        decimal recovered_amount
        decimal cutloss_amount
        date settlement_date
        string approval_status
        bigint approved_by FK
    }
```

### 4.2 Detail Struktur Tabel Utama

1. **`financing_cases`**
   * `id`: `bigIncrements`
   * `account_number`: `string(30)->unique()` (Nomor Rekening Pembiayaan CBS)
   * `cif_number`: `string(20)`
   * `debtor_name`: `string(150)`
   * `branch_id`: `foreignId('branches')`
   * `pic_legal_id`: `foreignId('users')->nullable()`
   * `akad_type`: `string(50)` (Murabahah, Musyarakah, Mudharabah, Ijarah)
   * `initial_category`: `string(20)` (`KOL_5`, `WRITE_OFF`, `AYDA`)
   * `os_pokok`: `decimal(18, 2)`
   * `os_margin`: `decimal(18, 2)`
   * `total_obligation`: `decimal(18, 2)`
   * `status`: `string(20)` (`OPEN`, `IN_PROGRESS`, `PROBATION`, `CLOSED`)
   * `target_completion_date`: `date()->nullable()`

2. **`resolution_strategies`**
   * Menyimpan jalur penyelesaian yang ditempuh. Jika jalur internal (misal: Somasi) tidak berhasil dan naik ke Gugatan Sederhana, jalur lama ditandai `ESCALATED` dan jalur baru dibuat dengan status `ACTIVE`, sehingga riwayat perpindahan strategi tetap terekam utuh.
   * `id`, `financing_case_id`, `category` (`INTERNAL`, `LITIGASI`, `PENYEHATAN`), `method` (`SOMASI`, `PENJUALAN_JAMINAN`, `LELANG_HT`, `PENJUALAN_AYDA`, `GUGATAN_SEDERHANA`, `GUGATAN_UMUM`, `RESTRUKTURISASI`), `court_case_no` (nullable), `court_name` (nullable), `status`, `started_at`.

3. **`action_logs`**
   * Jantung pencatatan gerak aksi harian tim Legal Corporate.
   * `id`, `resolution_strategy_id`, `created_by`, `stage_code`, `stage_title`, `description`, `action_date`, `next_action_date` (memicu pengingat jadwal sidang/somasi berikutnya), `legal_cost` (`decimal(15, 2)`).

4. **`case_settlements`**
   * Mencatat hasil akhir penyelesaian pembiayaan.
   * `id`, `financing_case_id`, `outcome_type` (`LUNAS_PENUH`, `PELUNASAN_CUTLOSS`, `KEMBALI_LANCAR`), `recovered_amount` (`decimal(18, 2)`), `cutloss_amount` (`decimal(18, 2)`), `settlement_date`, `approval_status` (`PENDING`, `APPROVED`, `REJECTED`), `approved_by`, `notes`.

---

## 5. Desain Antarmuka & Pengalaman Pengguna (UI/UX)

Menggunakan **Livewire 4.4 + Alpine.js 3.16 + Tailwind CSS 4.3**, antarmuka dirancang responsif dengan pembaruan DOM parsial (*improved DOM morphing*) yang sangat cepat.

### 5.1 Modul Antarmuka Utama
1. **Executive & Legal KPI Dashboard:**
   * **Kartu Ringkasan (KPI Cards):** Total Portofolio Bermasalah (Rp), Total Recovery Bulan Ini (Rp), Rasio Penyelesaian Kasus (%), dan Total Sisa Cut-Loss (Rp).
   * **Grafik Performa Cabang & Jalur Penyelesaian:** Perbandingan efektivitas penyelesaian antara jalur Internal, Gugatan Sederhana, Gugatan Umum, dan Penyehatan.
   * **Leaderboard Kinerja Legal Corporate:** Tabel peringkat PIC Legal berdasarkan jumlah kasus selesai, nilai *recovery*, dan kepatuhan jadwal tindak lanjut (*SLA Compliance*).
   * **Widget Agenda Mendatang:** Daftar jadwal sidang pengadilan dan batas waktu somasi dalam 7 hari ke depan.
2. **Workspace Detail Kasus & Timeline Gerak Aksi:**
   * **Panel Kiri (Info Pembiayaan & Agunan):** Menampilkan detail rekening, saldo pokok/margin, status awal (Kol 5 / WO / AYDA), serta informasi nilai pasar & likuidasi agunan.
   * **Panel Kanan (Interactive Timeline):** Menampilkan urutan vertikal setiap aktivitas dari awal hingga akhir, lengkap dengan tombol pratinjau dokumen PDF/foto bukti di tempat.
   * **Tombol Aksi Cepat:** `[+ Catat Progres Tahapan]`, `[Ganti / Eskalasi Jalur]`, dan `[Selesaikan / Tutup Kasus]`.
3. **Modul Pemantauan Penyehatan (Probation Tracker):**
   * Menampilkan daftar pembiayaan yang sedang dalam proses pemulihan dari Macet ke Lancar, lengkap dengan indikator checklist pembayaran angsuran bulan ke-1, ke-2, dan ke-3 sebelum resmi ditutup sebagai `KEMBALI_LANCAR`.

---

## 6. Technology Stack (Latest Stable Versions)

Seluruh komponen menggunakan rilis stabil (*stable release*) terbaru yang memiliki dukungan pembaruan keamanan jangka panjang (*long-term security support*).

| Komponen | Teknologi & Versi Stabil | Kegunaan & Keunggulan |
| :--- | :--- | :--- |
| **Runtime Bahasa** | **PHP 8.5** *(Active Support s.d. Des 2027, Security s.d. Des 2029)* | Performa eksekusi lebih cepat, tipe data ketat (*strict typing*), dan dukungan penuh untuk Laravel 13. |
| **Core Framework** | **Laravel 13.x** *(Bug Fixes s.d. Q3 2027, Security s.d. Q1 2028)* | Framework utama dengan fitur `PreventRequestForgery`, `Queue::route()`, dan performa optimal. |
| **Fullstack UI & Reactivity** | **Livewire 4.4.x + Alpine.js 3.16.x** | Mendukung *Dedicated Form Objects*, *optimized DOM morphing*, dan interaktivitas tinggi tanpa *build* SPA terpisah. |
| **Starter Kit & Auth** | **Laravel Livewire Starter Kit + Laravel Fortify** | Sistem autentikasi resmi terbaru dari Laravel (menggantikan Breeze/Jetstream) dengan dukungan **2FA (Two-Factor Authentication)** dan **Passkeys (WebAuthn)**. |
| **Styling CSS** | **Tailwind CSS 4.3.x** | Engine CSS v4 yang jauh lebih ringan dan cepat untuk antarmuka desktop maupun perangkat mobile tim lapangan. |
| **Build Tool** | **Vite 6.x** | Kompilasi aset frontend dan Hot Module Replacement (HMR) instan. |
| **Database Utama** | **PostgreSQL 19.0** *(Support s.d. Nov 2031)* | RDBMS kelas enterprise dengan integritas transaksi tinggi (*ACID*), kompresi TOAST LZ4 default, dan dukungan penuh untuk audit data perbankan. |
| **In-Memory Cache & Queue** | **Redis 7.4+ / Valkey 8.x** | Manajemen sesi, *rate limiting* login, dan antrean notifikasi jadwal sidang/SLA. |
| **Role & Permission** | **Spatie Laravel-Permission v6** | Pengaturan hak akses granular (`Legal Officer`, `Head of Legal`, `Pincab`, `Direksi`, `Admin`). |
| **Audit Trail** | **Spatie Laravel-Activitylog v4** | Pencatatan otomatis histori perubahan data (*before & after*) untuk kebutuhan audit internal dan OJK. |
| **Ekspor Laporan** | **Maatwebsite/Laravel-Excel** & **Barryvdh/Laravel-DomPDF** | Ekspor rekap kinerja Legal Corporate, daftar kasus cabang, dan lembar persetujuan *cut-loss* ke Excel/PDF. |
| **Visualisasi Grafik** | **ApexCharts 4.x** | Grafik interaktif pada dashboard eksekutif. |

---

## 7. Keamanan, Audit Trail, & Kepatuhan BPRS

1. **Autentikasi Ganda & Passkey (Laravel Fortify):** Mewajibkan *Two-Factor Authentication (2FA)* bagi akun dengan wewenang persetujuan (*Head of Legal*, *Komite*, dan *Direksi*) untuk mengamankan otorisasi *cut-loss*.
2. **Proteksi Dokumen Legal (Private Storage):** Seluruh unggahan berkas (Somasi, Akta Jaminan, Relaas Sidang, Bukti Lunas) disimpan di direktori `storage/app/private` dan hanya dapat diakses melalui *Signed Route* setelah verifikasi hak akses cabang/peran pengguna.
3. **Alur Persetujuan Bertingkat (Maker-Checker-Approver):**
   * Staf Legal (*Maker*) menginput pengajuan penutupan kasus (khususnya jika terdapat **Sisa Cut-Loss**).
   * Head of Legal (*Checker*) memverifikasi kelengkapan dokumen bukti.
   * Direksi / Komite Pembiayaan (*Approver*) menyetujui nominal *cut-loss* sebelum status kasus resmi berubah menjadi `CLOSED`.
4. **Kepatuhan Akad Syariah & POJK:**
   * Pencatatan nominal kewajiban memisahkan secara tegas antara **Sisa Pokok** dan **Margin/Bagi Hasil** agar perhitungan penyelesaian dan potongan pelunasan (*muqassah*) sesuai prinsip syariah.
   * Pembiayaan yang diselesaikan melalui jalur penyehatan wajib melewati periode pemantauan angsuran lancar sebelum sistem mengizinkan status akhir `KEMBALI_LANCAR`.