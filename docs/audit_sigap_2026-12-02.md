# Laporan Audit SIGAP-BPRS

- **Tanggal audit:** 2 Desember 2026
- **Cakupan:** seluruh codebase (`app/`, `routes/`, `config/`, `database/migrations/`, `resources/views/`, `composer.json`, `.env.example`)
- **Metode:** pembacaan kode statis, `php artisan route:list -v`, `composer audit`
- **Skill acuan:** `laravel-best-practices`, `laravel-owasp-security`, `laravel-database-optimization`
- **Status:** audit saja — tidak ada perubahan kode yang dilakukan

## Stack Terdeteksi

| Komponen | Versi / Keterangan |
|---|---|
| Framework | Laravel 13.x (slim skeleton, monolit modular) |
| PHP | 8.4 (composer mensyaratkan `^8.2`) |
| UI | Livewire 4.x + Volt 1.x + Flux 2.x + Alpine.js |
| CSS / Build | Tailwind CSS 4, Vite 6 |
| Auth | Laravel Fortify 1.44 (2FA, passkeys, rate limiting) |
| Otorisasi | Spatie Laravel-Permission 8.5 |
| Audit trail | Spatie Laravel-Activitylog 5.1 |
| Database | PostgreSQL (`sigap_bprs`), Redis untuk cache/session/queue |
| Ekspor | maatwebsite/excel 4.0, barryvdh/laravel-dompdf 3.1 |
| Testing | PHPUnit 11.5 (Pest tidak terpasang) |

**No React/Inertia.js detected — checklist Laravel OWASP diterapkan tanpa bagian React/Inertia.**

---

## Ringkasan Eksekutif

| Tingkat | Jumlah |
|---|---|
| Critical | 5 |
| High | 6 |
| Medium | 13 |
| Low | 6 |
| Area lulus (PASS) | 11 |

Tiga temuan paling mendesak:

1. **Hapus cabang menghapus permanen seluruh kasus** (C1) — risiko kehilangan data.
2. **Aksi mutasi probation hanya dilindungi policy `view`** (C2) — broken access control.
3. **Middleware 2FA approver tidak pernah terpasang** (C3) — kebijakan Blueprint §7 tidak berjalan.

---

## Critical

### C1. Hapus cabang = hapus permanen seluruh kasus

**Lokasi:** `app/Livewire/Master/BranchManager.php:61-65`, `database/migrations/2026_12_02_150200_create_financing_cases_table.php:16`

`BranchManager::delete()` memanggil `delete()` langsung tanpa memeriksa relasi, sementara `financing_cases.branch_id` memakai `cascadeOnDelete()`. Satu klik menghapus seluruh kasus beserta strategi, action log, dokumen, settlement, dan probation monitoring di cabang tersebut.

**Rekomendasi:** tolak penghapusan bila `financing_cases_count > 0`, atau ubah FK menjadi `restrictOnDelete()` dan terapkan soft delete.

### C2. Aksi mutasi probation dilindungi policy `view`

**Lokasi:** `app/Livewire/Probation/ProbationMonitor.php:22-45`, `app/Policies/FinancingCasePolicy.php:20-28`, `app/Services/ProbationService.php`

`togglePaid()` dan `close()` hanya memanggil `Gate::authorize('view', $case)`. Karena `view` mengizinkan seluruh user satu cabang, Pincab atau Legal Officer mana pun dapat menandai angsuran lunas dan menutup kasus sebagai Kembali Lancar. `ProbationService::closeAsRecovered()` juga tidak memanggil `guardSelfApproval()`.

**Rekomendasi:** tambahkan policy khusus (`manageProbation` / `close`) yang mensyaratkan `pic_legal_id === user->id` atau role Legal Officer/Super Admin, dan terapkan pemisahan tugas maker-checker.

### C3. Middleware 2FA approver tidak pernah dipasang

**Lokasi:** `bootstrap/app.php:19-24`, `app/Http/Middleware/EnsureTwoFactorEnabled.php:12`

Alias `twofactor` terdaftar, tetapi grep seluruh `app/` hanya menemukan deklarasi kelasnya — tidak ada route yang memasang middleware tersebut. Kebijakan "2FA wajib bagi approver" (Blueprint §7) tidak berjalan.

**Rekomendasi:** pasang `->middleware('twofactor')` pada route `approvals` dan grup aksi approve.

### C4. IDOR lintas kasus pada pencatatan gerak aksi

**Lokasi:** `app/Livewire/Cases/CaseWorkspace.php:106-120`, `app/Policies/ActionLogPolicy.php:24-27`

`strategyId` divalidasi hanya dengan `exists:resolution_strategies,id`, lalu `findOrFail()` tanpa memverifikasi strategi milik `$this->financingCase`. `ActionLogPolicy::create()` hanya memeriksa role tanpa kepemilikan kasus. User dapat menyisipkan tahapan ke kasus cabang lain.

**Rekomendasi:** gunakan `Rule::exists('resolution_strategies', 'id')->where('financing_case_id', $this->financingCase->id)`.

### C5. Upload dokumen tanpa whitelist MIME

**Lokasi:** `app/Livewire/Cases/CaseWorkspace.php:114`

Aturan validasi `'document' => ['nullable', 'file', 'max:10240']` tidak membatasi tipe berkas. File `.php`, `.svg`, atau `.html` dapat masuk ke storage privat dan disajikan `inline`.

**Rekomendasi:** tambahkan `mimes:pdf,jpg,jpeg,png` dan `mimetypes`, serta paksa `Content-Disposition: attachment` untuk tipe non-gambar.

---

## High

### H1. Route `approvals` tanpa middleware permission/role

**Lokasi:** `routes/web.php:29`

Terverifikasi via `php artisan route:list -v --path=approvals`: route hanya memiliki middleware `web`, `Authenticate`, dan `EnsureEmailIsVerified`. Pincab/Legal Officer dapat membuka daftar pengajuan pending cabangnya. Aksi `approve()` memang dijaga policy, tetapi paparan data tetap terjadi.

### H2. Verifikasi email tidak ditegakkan

**Lokasi:** `app/Models/User.php:5-17`, `config/fortify.php:189`

`MustVerifyEmail` di-comment dan `Features::emailVerification()` dinonaktifkan, padahal route memakai middleware `verified`. Laravel meloloskan user yang tidak mengimplementasikan interface tersebut, sehingga middleware `verified` efektif tidak berfungsi.

### H3. Jejak pengaju (maker) hilang

**Lokasi:** `app/Services/ApprovalService.php:25-41, 81-86`

`submit()` menerima `User $maker` tetapi closure hanya `use ($case, $data)` — parameter tidak disimpan. Akibatnya `guardSelfApproval()` memakai `pic_legal_id` sebagai proxy, bukan pengaju sesungguhnya. Maker-checker tidak dapat diaudit.

**Rekomendasi:** tambah kolom `submitted_by` pada `case_settlements` dan bandingkan dengan `approved_by`.

### H4. Disk `local` menunjuk root privat dengan `serve => true`

**Lokasi:** `config/filesystems.php:33-44`

Disk `local` dan `private` berbagi root `storage/app/private`, dan `local` mengaktifkan `serve`. Route `GET|PUT /storage/{path}` (`storage.local`) aktif. Saat ini GET/PUT tetap menuntut signature (visibility private), tetapi ini permukaan serang ganda yang tidak perlu dan berisiko bila ada pemanggilan `Storage::disk('local')->temporaryUrl()`.

**Rekomendasi:** set `serve => false` pada disk `local`, atau pisahkan root menjadi `storage/app/local`.

### H5. `signedUrl()` adalah public Livewire method

**Lokasi:** `app/Livewire/Cases/CaseWorkspace.php:217-220`

Livewire melakukan implicit model binding dari ID yang dikirim client, sehingga user terautentikasi dapat meminta signed URL untuk `ActionDocument` ID sembarang. Akses file tetap diperiksa `Gate` di controller, jadi dampaknya adalah oracle keberadaan dokumen, bukan kebocoran isi.

**Rekomendasi:** tambahkan `Gate::authorize('view', $document->actionLog)` di dalam method, atau jadikan `private` dan hitung URL saat render.

### H6. Route detail kasus tanpa `can:view`

**Lokasi:** `routes/web.php:27`

Otorisasi hanya dilakukan di `mount()`. Berfungsi, tetapi melanggar defense-in-depth dan tidak konsisten dengan route `cases.index` yang memakai `can:viewAny`.

---

## Medium

| # | Temuan | Lokasi |
|---|---|---|
| M1 | N+1 berat: `perPic()` ±6 query per Legal Officer; `perBranch()` 2 query per cabang; diwarisi `LegalPerformanceExport` | `app/Services/LegalKpiService.php:63-136` |
| M2 | Index FK hilang (PostgreSQL tidak auto-index FK): `action_logs.created_by`, `action_logs.resolution_strategy_id`, `resolution_strategies.financing_case_id`, `case_settlements.financing_case_id`, `action_documents.action_log_id` | migration `action_logs`, `resolution_strategies`, `case_settlements`, `action_documents` |
| M3 | Kolom pencarian/filter tanpa index: `financing_cases.cif_number`, `created_at`, `target_completion_date` | `database/migrations/2026_12_02_150200_create_financing_cases_table.php:27-29` |
| M4 | Query tanpa batas: `timelineForCase()->get()`, pending approvals `->get()`, probation `->get()`, `perPage` public tanpa validasi | `ActionTimelineService`, `SettlementApproval`, `ProbationMonitor`, `CaseTable` |
| M5 | Password policy tidak konsisten: `min:8` vs `Password::defaults()` Fortify | `app/Livewire/Master/UserManager.php:57-63` |
| M6 | Tidak ada security headers (CSP, X-Frame-Options, HSTS, Referrer-Policy); `withExceptions` kosong | `bootstrap/app.php:17-28` |
| M7 | `Model::preventLazyLoading()` tidak aktif di non-produksi | `app/Providers/AppServiceProvider.php:24-28` |
| M8 | `ActionDocument` tidak memakai `LogsActivity` — unggah/hapus dokumen legal tidak teraudit | `app/Models/ActionDocument.php` |
| M9 | Parameter ekspor tidak divalidasi (`start`, `end`, `branch_id`) | `app/Http/Controllers/ReportController.php:30-49` |
| M10 | Duplikasi `OVERSEER_ROLES` di 5 lokasi (Policy, ReportController, Dashboard, ReportCenter, CaseTable) | `app/Policies/FinancingCasePolicy.php:13` dll. |
| M11 | Session lifetime 120 menit dan `SESSION_ENCRYPT=false` untuk aplikasi keuangan | `config/session.php:35-50` |
| M12 | `fortify.home => '/home'` menunjuk route yang tidak ada | `config/fortify.php:76` |
| M13 | Hapus user tanpa proteksi bila punya kasus; `pic_legal_id` menjadi `nullOnDelete` tanpa peringatan | `app/Livewire/Master/UserManager.php:85-95` |

---

## Low

- `BranchManager::save()` memakai konkatenasi string pada rule `unique` — ganti `Rule::unique()->ignore()` (`app/Livewire/Master/BranchManager.php:42-47`).
- `UserManager` dan `BranchManager` tanpa `Gate::authorize` in-method (hanya bergantung route `role:Super Admin`).
- `ActionLogPolicy::view()` melakukan lazy-load berantai `resolutionStrategy?->financingCase?->branch_id` (`app/Policies/ActionLogPolicy.php:15-22`).
- Dua jalur login: Volt kustom dan Fortify — duplikasi arsitektur auth.
- `CaseWorkspace::render()` lazy-load `collaterals` dan `settlement` (`app/Livewire/Cases/CaseWorkspace.php:235-236`).
- `composer.json` memakai `minimum-stability: dev`; `.env.example` memakai `DB_USERNAME=postgres` dan `APP_DEBUG=true`.

---

## Checklist OWASP Top 10

| Kategori | Status | Catatan |
|---|---|---|
| A01 Broken Access Control | **FAIL** | C2, C4, H1, H5, H6 |
| A02 Cryptographic Failures | **PASS** | Cast `hashed`, `$hidden` untuk PII, cookie `http_only`; catatan M11 |
| A03 Injection | **PASS** | Eloquent binding; tidak ada raw query dengan input user; Blade escaped |
| A04 Insecure Design | **FAIL** | C1 (cascade delete), H3 (maker tidak tersimpan), C2 |
| A05 Security Misconfiguration | **FAIL** | H4, M6, M11, `.env.example` memakai superuser |
| A06 Vulnerable Components | **PASS** | `composer audit` → *No security vulnerability advisories found* |
| A07 Auth Failures | **FAIL** | C3 (2FA tidak aktif), H2 (email verify tidak aktif), dual login |
| A08 Data Integrity | **FAIL** | M8 (dokumen tidak teraudit), H3 |
| A09 Logging & Monitoring | **PARTIAL** | `LogsActivity` ada di model inti; belum ada monitoring login gagal |
| A10 SSRF | **PASS** | Tidak ada outbound request berbasis input user |

**Additional checks:**

| Pemeriksaan | Status | Catatan |
|---|---|---|
| Command injection | PASS | Tidak ada `exec`/`shell_exec` dengan input user |
| XSS | PASS | Nol `{!! !!}` di seluruh `resources/views` |
| Mass assignment | PASS | Semua model memakai `$fillable` eksplisit; tidak ada `$guarded = []` |
| File upload | FAIL | C5 — tanpa whitelist MIME |
| Security headers | FAIL | M6 |

---

## Laravel Best Practices

| Area | Status | Catatan |
|---|---|---|
| Routing & middleware | FAIL | H1, H6 — route `approvals` dan `cases.show` tanpa middleware otorisasi eksplisit |
| Validasi | FAIL | C4, C5, M9 — validasi tidak memeriksa kepemilikan dan tipe berkas |
| Konsistensi kebijakan password | FAIL | M5 — `UserManager` tidak memakai `Password::defaults()` |
| DRY | FAIL | M10 — `OVERSEER_ROLES` terduplikasi di 5 lokasi |
| Arsitektur auth | WARNING | Dua jalur login (Volt kustom + Fortify) |
| Config | WARNING | M12 (`fortify.home`), `minimum-stability: dev` |
| Queue & notifikasi | PASS | `ShouldQueue` + `Queue::route()` untuk antrean `notifications` |
| Transaksi database | PASS | `DB::transaction` pada approval dan eskalasi strategi |
| Audit trail | PARTIAL | Model inti memakai `LogsActivity`; `ActionDocument` belum |
| Blade & escaping | PASS | Semua output memakai `{{ }}` |

---

## Database Optimization — Prioritas

1. **Index FK (M2/M3)** — dampak terbesar dengan biaya terkecil. Tambahkan migration index untuk 5 FK serta `cif_number`, `created_at`, `target_completion_date`.
2. **N+1 `LegalKpiService` (M1)** — ganti loop per-user dengan agregasi `groupBy` + `withCount`/`withSum`; perbaikan ini juga memperbaiki `LegalPerformanceExport`.
3. **Query tanpa batas (M4)** — paginate timeline dan pending approvals; batasi `perPage` via `#[Validate]` atau whitelist `[10, 25, 50, 100]`.
4. **`preventLazyLoading()` (M7)** — aktifkan di non-produksi untuk menangkap regresi N+1 lebih awal.

### Rekomendasi migration index

```php
// action_logs
$table->index('created_by');
$table->index('resolution_strategy_id'); // FK tidak otomatis berindex di PostgreSQL

// resolution_strategies
$table->index('financing_case_id');

// case_settlements
$table->index('financing_case_id');

// action_documents
$table->index('action_log_id');

// financing_cases
$table->index('cif_number');
$table->index('created_at');
$table->index('target_completion_date');
```

---

## Area yang Sudah Baik (PASS)

- `CaseTable` memakai whitelist kolom sort — aman dari SQL injection kolom.
- Perhitungan cut-loss 100% di server; klien tidak dapat memaksa recovery melebihi total.
- Dokumen privat: `Gate::authorize` + signed URL + `Cache-Control: no-store` di `PrivateDocumentController`.
- Login Volt: rate limit 5/menit, `Session::regenerate()`, dan event `Lockout`.
- Fortify limiter `login`, `two-factor`, dan `passkeys` terkonfigurasi.
- `.env` ter-gitignore; `composer audit` bersih.
- Seluruh output Blade memakai `{{ }}`; tidak ada `{!! !!}`.
- `scopeVisibleTo` konsisten dipakai pada query listing.
- `DB::transaction` diterapkan pada alur approval dan eskalasi strategi.
- Semua model memakai `$fillable` eksplisit.
- Private storage berada di luar `public/`.

---

## Perintah Verifikasi Lanjutan

```bash
composer audit
npm audit
php artisan about
php artisan route:list -v
php artisan db:show --counts
```

---

## Rekomendasi Urutan Perbaikan

1. **Critical:** C1 (proteksi hapus cabang), C2 (policy probation), C3 (pasang middleware 2FA), C4 (validasi kepemilikan strategi), C5 (whitelist MIME).
2. **High:** H1 (middleware route approvals), H2 (email verification), H3 (kolom `submitted_by`), H4 (`serve => false`), H5 (otorisasi `signedUrl`), H6 (`can:view`).
3. **Medium:** index migration (M2/M3), refactor N+1 (M1), pagination (M4), security headers (M6), `preventLazyLoading` (M7).
4. **Low:** konsistensi kode dan konfigurasi.

> Dokumen ini hanya memuat hasil audit. Perbaikan kode belum diterapkan dan menunggu persetujuan.
