# Rencana Implementasi & Daftar Tugas — SIGAP-BPRS

> Dokumen ini adalah **task list lengkap** untuk membangun SIGAP-BPRS sesuai
> [blueprint_sigap.md](file:///d:/laragon/www/sigap/docs/blueprint_sigap.md) v3.0.
> Pada tahap eksekusi, dokumen ini akan di-materialisasi menjadi `d:\laragon\www\sigap\task.md`
> sebagai pelacak progres permanen.

---

## 1. Ringkasan

Membangun aplikasi **Fullstack Laravel 13 + Livewire 4** untuk monitoring Gerak Aksi
Penyelesaian Pembiayaan Bermasalah BPRS, mencakup: master kasus, timeline gerak aksi,
multi-jalur penyelesaian (Internal / Litigasi / Penyehatan), probation tracker,
alur persetujuan cut-loss (maker-checker-approver), KPI dashboard, dan laporan ekspor.

**Deliverable tahap ini:** dokumen `task.md` berisi seluruh daftar tugas pembangunan sistem.
Implementasi kode dilakukan setelah task list disetujui, mengikuti urutan fase di bawah.

---

## 2. Analisis Kondisi Saat Ini (Current State)

- Workspace `d:\laragon\www\sigap` **hanya berisi** `docs/blueprint_sigap.md`. Belum ada kode aplikasi.
- Belum ada folder memori proyek (`~/.trae/memory/.../sigap`) → tidak ada konteks historis.

**Kondisi lingkungan lokal (terverifikasi):**

| Komponen | Tersedia di mesin | Catatan |
| :--- | :--- | :--- |
| PHP | **8.4.12 (NTS)** | Blueprint minta 8.5 → dipakai 8.4.12 (kompatibel Laravel 13) |
| Composer | 2.10.3 | OK |
| Node / npm | v24.21.0 / 12.2.3 | OK untuk Vite 6 |
| PostgreSQL | **18.2**, listen `127.0.0.1:5432`, auth `trust` | Blueprint minta 19 → dipakai 18.2 |
| MySQL | 8.4.3 / 9.6.0 | tidak dipakai (keputusan: PostgreSQL) |
| Redis | tersedia via Laragon | untuk cache/queue/session |
| Laravel Installer | 5.32.0 | tersedia |
| Ekstensi PHP | pdo_pgsql, pgsql, pdo_mysql, gd, intl, zip, fileinfo | OK |
| Ekstensi `php_redis` | **tidak terlihat aktif** | gunakan `predis/predis` atau aktifkan ekstensi |

**Ketersediaan paket (terverifikasi via composer):**
- `laravel/laravel` → **v13.11.0** (latest 13.x)
- `livewire/livewire` → **v4.4.10**
- `laravel/fortify` → **v1.44.0**
- `laravel/livewire-starter-kit` → **v1.0.1**
- `spatie/laravel-permission` → **8.5.2** (blueprint sebut v6 → dipakai v8 terbaru)
- `spatie/laravel-activitylog` → **5.1.6** (blueprint sebut v4 → dipakai v5 terbaru)
- `maatwebsite/excel` → **4.0.7**; `barryvdh/laravel-dompdf` → **3.1.2**

---

## 3. Keputusan & Asumsi (Decisions)

| # | Topik | Keputusan |
| :--- | :--- | :--- |
| D1 | Runtime PHP | Pakai **PHP 8.4.12** lokal (bukan 8.5). Laravel 13 berjalan normal di 8.4. |
| D2 | Database | **PostgreSQL 18.2** lokal, database `sigap_bprs`, user `postgres`, tanpa password (trust). |
| D3 | Data CBS | **Seeder saja** (sesuai jawaban user). Tidak ada integrasi CBS nyata; dibuat `SyncCbsPortfolioService` sebagai abstraksi + sumber seeder agar mudah diganti nanti. |
| D4 | Base scaffold | Pakai **`laravel/livewire-starter-kit`** sebagai basis (sudah termasuk Livewire + auth + Tailwind 4), lalu tambah Fortify. Fallback: `laravel/laravel` + pasang Fortify/Livewire manual bila starter kit tidak kompatibel. |
| D5 | Direktori tidak kosong | `docs/` sudah ada → project dibuat di folder sementara lalu isinya dipindah ke `d:\laragon\www\sigap` (tanpa menimpa `docs/`). |
| D6 | Versi paket | Selalu pakai rilis stabil terbaru yang kompatibel (Spatie v8/v5, Excel v4, DomPDF v3) walau blueprint menyebut versi lebih lama. |
| D7 | Tabel Probation | Blueprint modul 5.3 memerlukan checklist bulanan, tetapi ERD tidak memuat tabelnya → **ditambahkan** tabel `probation_monitorings` (di luar ERD, diperlukan modul). |
| D8 | Redis | Gunakan `predis/predis` bila `php_redis` tidak aktif; fallback cache/queue ke `database` bila Redis bermasalah. |
| D9 | Bahasa UI | Antarmuka berbahasa **Indonesia** (target pengguna BPRS). |

**Catatan penyimpangan dari blueprint** (dikonfirmasi/dicatat, bukan diabaikan diam-diam):
PHP 8.5→8.4, PostgreSQL 19→18, Spatie v6/v4→v8/v5, tambah tabel probation.

---

## 4. Struktur Target (mengikuti Blueprint §3, gaya Laravel 11+ slim skeleton)

```text
app/
├── Console/Commands/        SyncCbsPortfolioCommand, SendSlaReminderCommand
├── Enums/                   PortfolioCategoryEnum, ResolutionCategoryEnum,
│                            ResolutionMethodEnum, SettlementOutcomeEnum,
│                            CaseStatusEnum, SettlementApprovalStatusEnum
├── Http/Controllers/        DashboardController, FinancingCaseController,
│                            PrivateDocumentController, ReportController
├── Livewire/                Cases/*, Forms/*, Probation/*
├── Models/                  Branch, User, FinancingCase, Collateral, ResolutionStrategy,
│                            ActionLog, ActionDocument, CaseSettlement, ProbationMonitoring
├── Policies/                FinancingCasePolicy, CaseSettlementPolicy, ...
└── Services/                CaseManagementService, ActionTimelineService,
                             ResolutionStrategyService, SettlementCalculatorService,
                             LegalKpiService, ProbationService, ApprovalService,
                             PrivateDocumentService, SyncCbsPortfolioService
bootstrap/app.php            registrasi middleware/route (Laravel 11+ style)
bootstrap/providers.php      daftar service provider
routes/web.php               route aplikasi + signed route dokumen
```

---

## 5. Daftar Tugas (Phased Task List)

### FASE 0 — Persiapan Lingkungan & Bootstrap Project

- **T0.1** Verifikasi ulang env: `php -v`, `composer -V`, `node -v`, cek port 5432 & Redis.
- **T0.2** Buat database PostgreSQL: `createdb -h 127.0.0.1 -U postgres sigap_bprs`
  (fallback via HeidiSQL/pgAdmin bila `createdb` gagal).
- **T0.3** Scaffold project: `composer create-project laravel/livewire-starter-kit d:\laragon\www\sigap-tmp`,
  lalu pindahkan seluruh isi (termasuk file titik) ke `d:\laragon\www\sigap`, pertahankan `docs/`.
  Hapus folder temp.
- **T0.4** Konfigurasi `.env` & `.env.example`: `DB_CONNECTION=pgsql`, host/port/db/user,
  `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis`, `APP_LOCALE=id`.
- **T0.5** Pasang dependensi: `laravel/fortify`, `spatie/laravel-permission`,
  `spatie/laravel-activitylog`, `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `predis/predis`.
- **T0.6** Pasang & konfigurasi frontend: Tailwind 4 (biasanya sudah ada di starter kit),
  Vite 6, `apexcharts` + `alpinejs` (Alpine sudah ada), setup di `resources/js/app.js` & `app.css`.
- **T0.7** Publish config & migration paket (permission, activitylog, fortify, excel, dompdf).
- **T0.8** Registrasi service provider di `bootstrap/providers.php`; sinkron `composer dump-autoload`.
- **T0.9** Jalankan `npm install` & `npm run build` untuk verifikasi toolchain.
- **T0.10** Inisialisasi git (opsional) + `.gitignore` (pastikan `.env`, `storage`, `node_modules` diabaikan).

**Kriteria selesai Fase 0:** `php artisan about` berjalan, login starter kit tampil di browser,
koneksi PostgreSQL hijau (`php artisan migrate` membuat tabel default).

---

### FASE 1 — Fondasi Database, Enum & Model

- **T1.1** Migrasi `branches` (`code` unik, `name`, timestamps).
- **T1.2** Modifikasi migrasi `users`: tambah `branch_id` (FK nullable), dukung Fortify 2FA & passkeys.
- **T1.3** Migrasi `financing_cases` (account_number unik, cif_number, debtor_name, branch_id,
  pic_legal_id nullable, akad_type, initial_category, os_pokok, os_margin, total_obligation,
  status, target_completion_date) — `decimal(18,2)`.
- **T1.4** Migrasi `collaterals` (financing_case_id, type, certificate_no, market_value,
  liquidation_value, is_ayda).
- **T1.5** Migrasi `resolution_strategies` (financing_case_id, category, method, court_case_no,
  court_name, status [ACTIVE/ESCALATED/COMPLETED], started_at).
- **T1.6** Migrasi `action_logs` (resolution_strategy_id, created_by, stage_code, stage_title,
  description, action_date, next_action_date, legal_cost `decimal(15,2)`).
- **T1.7** Migrasi `action_documents` (action_log_id, doc_type, file_name, file_path).
- **T1.8** Migrasi `case_settlements` (financing_case_id, outcome_type, recovered_amount,
  cutloss_amount, settlement_date, approval_status [PENDING/APPROVED/REJECTED], approved_by, notes).
- **T1.9** Migrasi `probation_monitorings` (financing_case_id, month_no 1..3, is_paid, paid_at,
  verified_by) — lihat D7.
- **T1.10** Migrasi tabel Spatie (roles, permissions, model_has_roles/…, activity_log) + kolom 2FA Fortify.
- **T1.11** Tambah index: `financing_cases(branch_id, status)`, `financing_cases(pic_legal_id)`,
  `action_logs(next_action_date)`, `resolution_strategies(status)`.
- **T1.12** Enum (PHP backed enum) sesuai Blueprint §3 + tambahan CaseStatus & ApprovalStatus.
- **T1.13** Model Eloquent + relasi + `$casts` (enum, decimal, date) untuk 9 model.
- **T1.14** Terapkan `LogsActivity` (Spatie Activitylog) pada FinancingCase, ResolutionStrategy,
  ActionLog, CaseSettlement.
- **T1.15** Policies: FinancingCasePolicy, CaseSettlementPolicy, ActionLogPolicy
  (batasi akses per cabang & per role).
- **T1.16** Factory & Seeder demo: Branch, User (+assign role), FinancingCase, Collateral,
  ResolutionStrategy, ActionLog, CaseSettlement, ProbationMonitoring.
- **T1.17** Seeder role & permission: `Legal Officer`, `Head of Legal`, `Pincab`, `Direksi`, `Super Admin`.

**Kriteria selesai Fase 1:** `php artisan migrate:fresh --seed` sukses; relasi model teruji.

---

### FASE 2 — Service Layer (Domain Logic)

- **T2.1** `CaseManagementService`: registrasi kasus, assign/ubah PIC, transisi status
  (OPEN→IN_PROGRESS→PROBATION→CLOSED).
- **T2.2** `ActionTimelineService`: tambah log tahapan, set `next_action_date`, ambil
  kronologi timeline per kasus.
- **T2.3** `ResolutionStrategyService`: buat jalur, eskalasi jalur (lama→`ESCALATED`, baru→`ACTIVE`),
  riwayat perpindahan strategi.
- **T2.4** `SettlementCalculatorService`: hitung recovery, cut-loss, proporsi pokok vs margin
  (sesuai prinsip syariah/muqassah).
- **T2.5** `LegalKpiService`: skor KPI per PIC & per cabang (kasus selesai, nilai recovery,
  SLA compliance).
- **T2.6** `ProbationService`: checklist pembayaran bulan 1–3, validasi kelayakan naik ke Kol 1.
- **T2.7** `ApprovalService`: alur maker → checker → approver untuk cut-loss;
  ubah `approval_status` dan kunci perubahan sampai disetujui.
- **T2.8** `PrivateDocumentService`: simpan di disk `private`, buat/validasi signed URL.
- **T2.9** `SyncCbsPortfolioService`: interface + implementasi sumber seeder (D3),
  dipanggil oleh `SyncCbsPortfolioCommand`.

---

### FASE 3 — Autentikasi, RBAC & Keamanan (Blueprint §7)

- **T3.1** Konfigurasi Fortify: login, reset password, **2FA**, **Passkeys**; wajib 2FA untuk
  role Head of Legal / Direksi / Komite.
- **T3.2** Middleware role/permission Spatie + registrasi di `bootstrap/app.php`.
- **T3.3** Otorisasi: policies + scope query per cabang (Pincab & Legal Officer hanya cabangnya).
- **T3.4** Activity log aktif untuk semua model kritikal (audit trail OJK).
- **T3.5** Konfigurasi keamanan: CSRF (PreventRequestForgery), rate limiting login (Redis),
  `APP_URL` HTTPS-ready.
- **T3.6** `private` disk di `config/filesystems.php` + route bertanda tangan (signed route)
  di `routes/web.php` untuk `PrivateDocumentController`.

---

### FASE 4 — UI/UX Livewire 4 + Tailwind 4 + Alpine (Blueprint §5)

- **T4.1** Layout utama: sidebar navigasi role-aware, topbar, gaya responsif (desktop + mobile).
- **T4.2** **Dashboard KPI**: 4 KPI card (Total Portofolio, Recovery Bulan Ini, Rasio Penyelesaian,
  Total Cut-Loss), grafik ApexCharts performa cabang & jalur, leaderboard PIC, widget agenda 7 hari.
- **T4.3** `Cases/CaseTable`: filter interaktif (Cabang, Status, PIC, kategori), pencarian,
  sorting, paginasi.
- **T4.4** Workspace Detail Kasus: panel kiri info pembiayaan & agunan, panel kanan timeline.
- **T4.5** `Cases/ActionTimeline`: timeline vertikal kronologis + pratinjau dokumen inline.
- **T4.6** `Cases/AddActionModal` + `Forms/ActionLogForm`: tambah tahapan + upload dokumen bukti.
- **T4.7** Komponen Ganti/Eskalasi Jalur (memakai `ResolutionStrategyService`).
- **T4.8** `Forms/SettlementForm` + UI approval cut-loss (maker-checker-approver).
- **T4.9** `Probation/ProbationMonitor`: checklist angsuran bulan 1–3 & tombol tutup ke KEMBALI_LANCAR.
- **T4.10** Master data CRUD (Branches, Users) untuk Super Admin.
- **T4.11** Pratinjau dokumen PDF/gambar via signed URL (aman, cek hak akses).

---

### FASE 5 — Laporan & Ekspor

- **T5.1** Excel export (Maatwebsite): rekap kinerja Legal, daftar kasus per cabang.
- **T5.2** PDF export (DomPDF): lembar persetujuan cut-loss, berita acara penyelesaian.
- **T5.3** `ReportController`: endpoint unduh + filter periode/cabang.
- **T5.4** Query export dioptimalkan (eager loading, hindari N+1).

---

### FASE 6 — Scheduler, Queue & Notifikasi

- **T6.1** `SendSlaReminderCommand`: notifikasi H-3 jadwal sidang & jatuh tempo somasi.
- **T6.2** `SyncCbsPortfolioCommand`: jalankan `SyncCbsPortfolioService` terjadwal.
- **T6.3** Registrasi scheduler di `routes/console.php` / `bootstrap/app.php`.
- **T6.4** Queue Redis + Notification classes (mail/database); konfigurasi `Queue::route()`.
- **T6.5** Setup mail (Mailpit Laragon) untuk uji notifikasi.

---

### FASE 7 — Pengujian & Kualitas

- **T7.1** Feature test: registrasi kasus, tambah timeline, eskalasi jalur, penutupan kasus.
- **T7.2** Unit test: `SettlementCalculatorService`, `LegalKpiService`, `ProbationService`.
- **T7.3** Policy/authorization test (akses lintas cabang ditolak).
- **T7.4** Jalankan Laravel Pint + analisis statis (Larastan opsional); pastikan bersih.
- **T7.5** End-to-end demo: seed data → jalankan alur lengkap dari open sampai closed.

---

### FASE 8 — Deployment & Operasional

- **T8.1** Konfigurasi produksi: Nginx/FrankenPHP, `php artisan optimize`, `storage:link`,
  permission storage, build aset (`npm run build`).
- **T8.2** Penjadwalan cron (`schedule:run`) & worker queue (Supervisor/Windows Service).
- **T8.3** Strategi backup PostgreSQL + retensi audit log.
- **T8.4** README operasional (instalasi, env, akun default).

---

## 6. Risiko & Mitigasi

| Risiko | Mitigasi |
| :--- | :--- |
| Starter kit tidak kompatibel Laravel 13 | Fallback ke `laravel/laravel` + pasang Livewire/Fortify manual (D4). |
| `php_redis` tidak aktif | Pakai `predis/predis`; fallback driver `database` (D8). |
| Versi blueprint ≠ versi lokal (PHP/DB/paket) | Sudah diputuskan di §3; tidak mengejar versi yang tidak tersedia. |
| Direktori kerja tidak kosong (ada `docs/`) | Buat project di temp lalu pindah (D5). |
| Cakupan besar (banyak modul) | Dikerjakan bertahap per fase; setiap fase punya kriteria selesai. |

---

## 7. Verifikasi Akhir

1. `php artisan migrate:fresh --seed` sukses tanpa error.
2. Login (termasuk 2FA) berfungsi; RBAC membatasi akses sesuai role/cabang.
3. Alur lengkap: buat kasus → timeline → eskalasi → settlement → approval → closed.
4. Probation: checklist 3 bulan → status `KEMBali_LANCAR` hanya setelah syarat terpenuhi.
5. Dashboard KPI & grafik menampilkan data; laporan Excel & PDF terunduh.
6. Scheduler mengirim reminder H-3; queue berjalan.
7. Dokumen legal hanya bisa diakses via signed URL sesuai hak akses.
8. `./vendor/bin/pint --test` bersih; seluruh test lulus.
