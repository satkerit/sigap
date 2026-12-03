# TASK.md — Daftar Tugas Pembangunan SIGAP-BPRS

**Proyek:** Sistem Informasi Gerak Aksi Penyelesaian Pembiayaan Bermasalah (SIGAP-BPRS)
**Referensi:** [docs/blueprint_sigap.md](docs/blueprint_sigap.md) v3.0 (Fullstack Laravel 13)
**Stack:** Laravel 13 · Livewire 4 · Alpine.js · Tailwind 4 · Vite 6 · PostgreSQL
**Status dokumen:** Task tracker — tandai `[x]` saat tugas selesai.

> Dokumen ini mencatat **seluruh tugas** untuk membangun sistem dari nol hingga siap operasional.
> Kerjakan berurutan per fase; setiap fase punya kriteria selesai sendiri.

---

## Versi & Lingkungan (terverifikasi di mesin lokal)

| Komponen | Blueprint | Lokal (dipakai) | Catatan |
| :--- | :--- | :--- | :--- |
| PHP | 8.5 | **8.4.12 NTS** | Laravel 13 kompatibel |
| Laravel | 13.x | **13.45.0** | latest stable |
| Livewire | 4.4 | **4.4.10** | latest stable |
| Laravel Fortify | — | **1.44.0** | 2FA & Passkeys |
| PostgreSQL | 19 | **18.2** (127.0.0.1:5432, auth `trust`) | DB `sigap_bprs`, user `postgres` |
| MySQL | — | 8.4.3 / 9.6.0 | tidak dipakai |
| Database Driver | PostgreSQL (bawaan) | cache/queue/session tanpa layanan tambahan |
| Node / npm | Vite 6 | v24.21.0 / 12.2.3 | OK |
| spatie/laravel-permission | v6 | **8.5.2** | pakai terbaru |
| spatie/laravel-activitylog | v4 | **5.1.6** | pakai terbaru |
| maatwebsite/excel | — | **4.0.7** | ekspor Excel |
| barryvdh/laravel-dompdf | — | **3.1.2** | ekspor PDF |

**Penyimpangan dari blueprint (disetujui/dicatat):** PHP 8.5→8.4, PostgreSQL 19→18,
Spatie v6/v4→v8/v5, penambahan tabel `probation_monitorings` (tidak ada di ERD tapi
dibutuhkan modul §5.3), data CBS memakai **seeder** (tidak ada integrasi CBS nyata).

---

## FASE 0 — Persiapan Lingkungan & Bootstrap Project

- [x] **T0.1** Verifikasi env: `php -v`, `composer -V`, `node -v`, cek port 5432 & koneksi database.
- [x] **T0.2** Buat database PostgreSQL `sigap_bprs` (`createdb -h 127.0.0.1 -U postgres sigap_bprs`).
- [x] **T0.3** Scaffold project (starter kit) di folder temp lalu pindahkan ke root, pertahankan `docs/`.
- [x] **T0.4** Konfigurasi `.env` & `.env.example` (pgsql, database driver, locale `id`).
- [x] **T0.5** Pasang dependensi: Fortify, Spatie Permission/Activitylog, Excel, DomPDF.
- [x] **T0.6** Setup frontend: Tailwind 4, Vite 6, Alpine, ApexCharts.
- [x] **T0.7** Publish config & migration paket.
- [x] **T0.8** Registrasi provider di `bootstrap/providers.php` + `composer dump-autoload`.
- [x] **T0.9** `npm install` & `npm run build`.
- [x] **T0.10** Inisialisasi git + `.gitignore`.

**Selesai bila:** `php artisan about` jalan, halaman login tampil, `php artisan migrate` sukses ke PostgreSQL.

---

## FASE 1 — Fondasi Database, Enum & Model

- [x] **T1.1** Migrasi `branches`.
- [x] **T1.2** Modifikasi migrasi `users` (`branch_id`, kolom 2FA Fortify).
- [x] **T1.3** Migrasi `financing_cases`.
- [x] **T1.4** Migrasi `collaterals`.
- [x] **T1.5** Migrasi `resolution_strategies`.
- [x] **T1.6** Migrasi `action_logs`.
- [x] **T1.7** Migrasi `action_documents`.
- [x] **T1.8** Migrasi `case_settlements`.
- [x] **T1.9** Migrasi `probation_monitorings`.
- [x] **T1.10** Migrasi tabel Spatie (permission & activitylog).
- [x] **T1.11** Tambah index performa (branch/status, pic, next_action_date).
- [x] **T1.12** Enum: PortfolioCategory, ResolutionCategory, ResolutionMethod, SettlementOutcome,
  CaseStatus, SettlementApprovalStatus.
- [x] **T1.13** Model Eloquent + relasi + casts (9 model).
- [x] **T1.14** Pasang `LogsActivity` pada model kritikal.
- [x] **T1.15** Policies: FinancingCase, CaseSettlement, ActionLog.
- [x] **T1.16** Factory & Seeder demo (semua entitas).
- [x] **T1.17** Seeder role & permission: Legal Officer, Head of Legal, Pincab, Direksi, Super Admin.

**Selesai bila:** `php artisan migrate:fresh --seed` sukses tanpa error. ✅ Terverifikasi 2026-12-02.

---

## FASE 2 — Service Layer (Domain Logic)

- [x] **T2.1** `CaseManagementService` (registrasi, assign PIC, transisi status).
- [x] **T2.2** `ActionTimelineService` (log tahapan, `next_action_date`, kronologi).
- [x] **T2.3** `ResolutionStrategyService` (buat jalur, eskalasi, riwayat strategi).
- [x] **T2.4** `SettlementCalculatorService` (recovery, cut-loss, proporsi pokok/margin).
- [x] **T2.5** `LegalKpiService` (KPI per PIC & cabang, SLA compliance).
- [x] **T2.6** `ProbationService` (checklist bulan 1–3, kelayakan Kembali Lancar).
- [x] **T2.7** `ApprovalService` (maker → checker → approver cut-loss).
- [x] **T2.8** `PrivateDocumentService` (disk private + signed URL).
- [x] **T2.9** `SyncCbsPortfolioService` (abstraksi + sumber seeder).

**Selesai bila:** seluruh service dipakai oleh komponen Livewire tanpa error. ✅ Terverifikasi 2026-12-02.

---

## FASE 3 — Autentikasi, RBAC & Keamanan

- [x] **T3.1** Konfigurasi Fortify (login, reset password, 2FA, Passkeys; wajib 2FA untuk approver).
- [x] **T3.2** Middleware role/permission Spatie + registrasi di `bootstrap/app.php`.
- [x] **T3.3** Otorisasi policies + scope query per cabang.
- [x] **T3.4** Activity log aktif untuk audit trail OJK.
- [x] **T3.5** Keamanan: CSRF, rate limiting login (cache database), `APP_URL` HTTPS-ready.
- [x] **T3.6** Disk `private` + signed route untuk `PrivateDocumentController`.

**Selesai bila:** `route:list` menampilkan `documents.show` (signed) & `settings.security`; scope cabang membatasi data. ✅ Terverifikasi 2026-12-02.

---

## FASE 4 — UI/UX Livewire 4 + Tailwind 4 + Alpine

- [x] **T4.1** Layout utama (sidebar role-aware, topbar, responsif).
- [x] **T4.2** Dashboard KPI (4 KPI card, grafik ApexCharts, leaderboard, widget agenda 7 hari).
- [x] **T4.3** `Cases/CaseTable` (filter cabang/status/PIC/kategori, pencarian, sorting, paginasi).
- [x] **T4.4** Workspace Detail Kasus (info pembiayaan & agunan + timeline).
- [x] **T4.5** `Cases/ActionTimeline` (timeline kronologis + pratinjau dokumen).
- [x] **T4.6** `Cases/AddActionModal` + `Forms/ActionLogForm` (tambah tahapan + upload bukti).
- [x] **T4.7** Komponen Ganti/Eskalasi Jalur.
- [x] **T4.8** `Forms/SettlementForm` + UI approval cut-loss.
- [x] **T4.9** `Probation/ProbationMonitor` (checklist 3 bulan + tutup ke KEMBALI_LANCAR).
- [x] **T4.10** Master data CRUD (Branches, Users) untuk Super Admin.
- [x] **T4.11** Pratinjau dokumen PDF/gambar via signed URL.

**Selesai bila:** seluruh halaman (Dashboard, Kasus, Workspace, Persetujuan, Probation, Master) merender tanpa error untuk tiap role; alur timeline → eskalasi → settlement → approval → probation teruji. ✅ Terverifikasi 2026-12-02.

---

## FASE 5 — Laporan & Ekspor

- [x] **T5.1** Excel export (rekap kinerja Legal, daftar kasus per cabang).
- [x] **T5.2** PDF export (lembar persetujuan cut-loss, berita acara penyelesaian).
- [x] **T5.3** `ReportController` (endpoint unduh + filter periode/cabang).
- [x] **T5.4** Optimasi query export (eager loading, hindari N+1).

**Selesai bila:** `/reports/*.xlsx` dan `/cases/{id}/*.pdf` terunduh dengan tipe konten benar. ✅ Terverifikasi 2026-12-02 (`ReportExportTest`).

---

## FASE 6 — Scheduler, Queue & Notifikasi

- [x] **T6.1** `SendSlaReminderCommand` (reminder H-3 sidang & jatuh tempo somasi).
- [x] **T6.2** `SyncCbsPortfolioCommand` (jalankan `SyncCbsPortfolioService`).
- [x] **T6.3** Registrasi scheduler.
- [x] **T6.4** Queue database + Notification classes + konfigurasi `Queue::route()`.
- [x] **T6.5** Setup mail (Mailpit) untuk uji notifikasi.

**Selesai bila:** `schedule:list` menampilkan 3 tugas; pengingat SLA terkirim ke PIC. ✅ Terverifikasi 2026-12-02 (`SlaReminderTest`).

---

## FASE 7 — Pengujian & Kualitas

- [x] **T7.1** Feature test (registrasi kasus, timeline, eskalasi, penutupan).
- [x] **T7.2** Unit test (SettlementCalculator, LegalKpi, Probation).
- [x] **T7.3** Policy/authorization test (akses lintas cabang ditolak).
- [x] **T7.4** Laravel Pint + analisis statis (Larastan opsional).
- [x] **T7.5** End-to-end demo (seed → open sampai closed).

**Selesai bila:** `pint --test` bersih & seluruh test lulus (67 test). ✅ Terverifikasi 2026-12-02.

---

## FASE 8 — Deployment & Operasional

- [x] **T8.1** Konfigurasi produksi (Nginx/FrankenPHP, `optimize`, `storage:link`, `npm run build`).
- [x] **T8.2** Cron `schedule:run` + worker queue.
- [x] **T8.3** Strategi backup PostgreSQL + retensi audit log.
- [x] **T8.4** README operasional (instalasi, env, akun default).

**Selesai bila:** `php artisan optimize` sukses tanpa konflik route; panduan operasional lengkap. ✅ Terverifikasi 2026-12-02.

---

## Verifikasi Akhir (Definition of Done)

1. [x] `php artisan migrate:fresh --seed` sukses tanpa error.
2. [x] Login (termasuk 2FA) berfungsi; RBAC membatasi akses per role/cabang.
3. [x] Alur lengkap: buat kasus → timeline → eskalasi → settlement → approval → closed.
4. [x] Probation: checklist 3 bulan → `KEMBALI_LANCAR` hanya setelah syarat terpenuhi.
5. [x] Dashboard KPI & grafik menampilkan data; laporan Excel & PDF terunduh.
6. [x] Scheduler mengirim reminder H-3; queue berjalan.
7. [x] Dokumen legal hanya dapat diakses via signed URL sesuai hak akses.
8. [x] `./vendor/bin/pint --test` bersih; seluruh test lulus.
