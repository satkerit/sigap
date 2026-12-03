# Audit UI/UX — Skill `antislop`

- **Tanggal audit:** 3 Desember 2026
- **Cakupan:** seluruh Blade view (`resources/views`), layout, komponen, dan stylesheet dasar (`resources/css/app.css`)
- **Metode:** pembacaan statis seluruh file view + penerapan 40 rule `antislop` (Hard Gate / Purpose-Gate / Quality Locks) + perhitungan kontras WCAG
- **Mode:** `antislop active: after` — **audit saja, tidak ada file source yang diubah**
- **Skill acuan:** `antislop`, `antislop-human`, `antislop-copywriting`, `antislop-layoutmobile`

## Design Read

> Reading this as: internal BPR Syariah case-management console for legal officers, approvers, and admins, in a dense operational Indonesian language, dial **ENERGY 1 / RHYTHM 1 / MOTION 1**.

Konsekuensi dial: tidak ada gradient/glow/animasi dekoratif, tidak ada kartu fitur marketing, satu keluarga warna netral, dan fokus utama pada keterbacaan tabel serta kejelasan status.

---

## Ringkasan Eksekutif

| Tingkat | Blok | Jumlah temuan |
|---|---|---|
| HIGH | Hard Gate | 16 |
| MEDIUM | Purpose-Gate | 14 |
| LOW | Quality Locks | 15 |
| **Total** | | **45** |

Lima temuan paling berdampak:

1. **`welcome.blade.php` masih halaman marketing Laravel** (001) — seluruh pengguna tak terautentikasi melihat branding pihak ketiga.
2. **`class="dark"` hardcoded di 5 layout** (002) — pemilih tema di halaman Appearance tidak berefek apa pun.
3. **Kontrol mati & residu starter kit** di header/sidebar (003, 006, 007) — Search tanpa aksi, link ke repo Laravel, `href="/settings/profile"` hardcoded.
4. **Em dash sistemik** pada 8 file (009) — termasuk di sel tabel data, menyamarkan arti "kosong".
5. **Kontras teks gagal WCAG AA** di 4 lokasi (010, 011) — status pembayaran dan teks bantuan sulit dibaca.

---

## Blok 1 — Hard Gate (HIGH)

| No | Rule | Lokasi | Temuan | Alasan | Rekomendasi |
|---|---|---|---|---|---|
| 001 | R-30, R-38 | `welcome.blade.php:7,51-52,62,89,111,119-263` | Halaman default `route('home')` adalah halaman marketing Laravel: `<title>Laravel</title>`, teks "Laravel has an incredibly rich ecosystem", link ke `laravel.com/docs`, `laracasts.com`, `cloud.laravel.com`, dan SVG logo Laravel raksasa. | Semua layout auth mengarah ke `route('home')`; pengguna tak terautentikasi melihat produk pihak lain, bukan SIGAP. | Ganti isi dengan landing/login SIGAP, atau ubah route `home` menjadi redirect ke `/login`. |
| 002 | R-34, R-21 | `components/layouts/app/header.blade.php:2`, `sidebar.blade.php:2`, `layouts/auth/simple.blade.php:2`, `layouts/auth/card.blade.php:2`, `layouts/auth/split.blade.php:2` | `<html class="dark">` ditulis statis di lima layout. | `@fluxAppearance` dan halaman Appearance (`settings/appearance.blade.php`) menjadi tidak berfungsi; pengguna tidak dapat memilih Light/System. | Hapus `class="dark"` statis, biarkan Flux appearance manager mengelola kelas tema. |
| 003 | R-30 | `header.blade.php:26-43,110-116` | Menu "Repository" dan "Documentation" mengarah ke `github.com/laravel/livewire-starter-kit` dan `laravel.com/docs/starter-kits`. | Residu starter kit tampil di navigasi produksi dan menyesatkan pengguna internal. | Hapus kedua item dari header desktop dan sidebar mobile. |
| 004 | R-30 | `layouts/auth/card.blade.php:14`, `layouts/auth/split.blade.php:14,35` | `config('app.name', 'Laravel')` — fallback nama aplikasi "Laravel". | Branding aplikasi salah bila setting belum terisi. | Gunakan `SystemSetting::get('app.name')` dengan fallback `SIGAP-BPRS`. |
| 005 | R-38 | `layouts/auth/split.blade.php:18` | `Inspiring::quotes()->random()` menampilkan kutipan acak di panel samping auth. | Konten fabrikasi/acak di UI, tidak relevan dengan domain perbankan syariah. | Hapus file (tidak dipakai) atau ganti dengan informasi produk yang benar. |
| 006 | R-26 | `header.blade.php:11,24,96`; `sidebar.blade.php:11` | `href="#"` pada logo aplikasi dan item navbar "Search". | Kontrol mati: diklik tidak melakukan apa pun; Search tidak pernah diimplementasikan. | Hapus item Search; logo cukup dibungkus `<a>` ke `route('dashboard')` tanpa `href` di komponen. |
| 007 | R-26 | `header.blade.php:76,128`; `sidebar.blade.php:78,128` | `href="/settings/profile"` ditulis hardcoded (3 tempat). | Melewati `route()`, rusak bila prefix/domain berubah, dan tidak konsisten dengan item nav lain. | Ganti dengan `route('settings.profile')`. |
| 008 | R-32 | `header.blade.php:10-12,95-97`; `sidebar.blade.php:10-12`; `components/app-logo.blade.php` | `<a>` membungkus `<x-app-logo href="#">`, padahal komponen `app-logo` tidak mendeklarasikan prop `href` sehingga atribut menggantung dan menghasilkan anchor bersarang. | HTML tidak valid, target fokus ganda untuk keyboard/screen reader. | Hapus `href` dari `x-app-logo`; pertahankan satu `<a>` pembungkus. |
| 009 | R-02 | `livewire/dashboard.blade.php:131`; `livewire/cases/case-table.blade.php:105,111`; `livewire/cases/case-workspace.blade.php:25,68,74,88,112,176`; `livewire/cases/settlement-approval.blade.php:37,38,100`; `livewire/probation/probation-monitor.blade.php:30`; `livewire/master/user-manager.blade.php:33,34` | Em dash (`—`) dipakai sebagai placeholder kosong dan pemisah teks di 8 file. | Em dash adalah penanda teks hasil AI; pada sel tabel juga menyamarkan perbedaan antara "data kosong" dan "data bernilai". | Placeholder kosong → `-`; pemisah → titik dua atau titik. |
| 010 | R-25 | `livewire/probation/probation-monitor.blade.php:51,66` | `text-neutral-400` untuk status angsuran dan teks "Belum dibuat" di atas latar putih. | Rasio kontras ≈ **2.55:1**, gagal WCAG AA (4.5:1) untuk teks normal; status kritis sulit dibaca. | Naikkan ke `text-neutral-600` (≈7:1) atau `text-neutral-500` + ikon status. |
| 011 | R-25 | `livewire/auth/forgot-password.blade.php:40`; `layouts/auth/simple.blade.php:89`; `livewire/auth/verify-email.blade.php:43` | `text-zinc-400` (≈2.5:1), `text-slate-500` di atas `bg-slate-950` (≈3.5:1), dan `text-green-600` (≈3.9:1). | Teks bantuan dan pesan status gagal kontras minimum. | Gunakan `-300` pada latar gelap dan `-600`/`-700` pada latar terang. |
| 012 | R-27 | `livewire/dashboard.blade.php`; `case-table.blade.php`; `case-workspace.blade.php`; `settlement-approval.blade.php`; `probation-monitor.blade.php`; `report-center.blade.php`; 4 view master | Tidak ada `wire:loading`/skeleton pada satu pun aksi async; chart ApexCharts tanpa empty state maupun loading state. | Pengguna tidak mendapat umpan balik saat filter/simpan/ekspor berjalan → klik berulang dan kesan aplikasi hang. | Tambahkan `wire:loading` pada tombol/aksi dan `flux:skeleton` untuk tabel/chart. |
| 013 | R-27 | `livewire/probation/probation-monitor.blade.php:74` | Tombol aksi `:disabled="! $eligible"` tanpa alasan yang terlihat. | Pengguna tidak tahu mengapa tombol tidak aktif (mis. angsuran sebelumnya belum lunas). | Tampilkan tooltip atau teks alasan di dekat tombol. |
| 014 | R-32, R-39 | `resources/css/app.css` (base layer) | Tidak ada `cursor: pointer` untuk kontrol interaktif, tidak ada `cursor: not-allowed` untuk kontrol disabled. | Preflight Tailwind 4 mengembalikan `cursor: default` pada `button`; tombol terasa mati saat hover. | Tambahkan aturan base untuk `button:not(:disabled)`, `[role="button"]`, `summary`, dan `label[for]`. |
| 015 | R-32 | `livewire/cases/case-table.blade.php:76,81,88`; `livewire/master/system-setting-manager.blade.php:11-20`; layout `<html lang>` | Tombol sortir tanpa `aria-sort` pada `<th>`; tab semu berbasis `flux:button` + `$set('activeTab')` tanpa `role="tablist"`/`role="tab"`/`aria-selected`; `<html lang>` mengikuti locale `en` padahal UI Indonesia. | Screen reader tidak dapat mengetahui kolom yang sedang tersortir maupun tab aktif; bahasa dokumen salah. | Tambahkan `aria-sort` dinamis, jadikan tab memakai `flux:tabs` atau atribut ARIA lengkap, set `APP_LOCALE=id`. |
| 016 | R-23 | `components/app-logo-icon.blade.php`; `components/placeholder-pattern.blade.php` | SVG path logo Laravel dan pola garis diagonal bawaan starter kit dipakai sebagai aset aplikasi. | Aset merek pihak lain dipakai tanpa konfirmasi; bukan identitas SIGAP. | Ganti dengan logo SIGAP-BPRS resmi atau hapus bila tidak dipakai. |

---

## Blok 2 — Purpose-Gate (MEDIUM)

| No | Rule | Lokasi | Temuan | Alasan | Rekomendasi |
|---|---|---|---|---|---|
| 017 | R-01 | `layouts/auth/simple.blade.php:30,33-34,55` | Gradient latar `from-slate-950 via-[#0c1a33]`, dua orb `blur-3xl`, dan gradient text pada kata "lebih sigap". | Dekorasi tanpa fungsi pada aplikasi operasional; bertentangan dengan dial ENERGY 1. | Ganti dengan latar solid/netral dan teks satu warna. |
| 018 | R-07 | `layouts/auth/simple.blade.php:6-11` | `.auth-grid` — pola grid 32px via `linear-gradient` ganda. | Pola grid dekoratif khas template AI, tidak membawa informasi. | Hapus. |
| 019 | R-09 | `layouts/auth/simple.blade.php:49-52`; `components/auth-header.blade.php:9-12` | Eyebrow capsule: border + background + dot + uppercase tracking. | Kombinasi penuh "capsule + dot + border + uppercase" adalah pola template yang tidak menambah makna. | Ganti dengan label teks biasa atau hapus. |
| 020 | R-10 | `layouts/auth/simple.blade.php:38,63,70,77,111` | ≥5 elemen memakai `backdrop-blur-sm`. | Glassmorphism berlebihan mengurangi kontras dan performa render. | Maksimal satu lapisan blur, sisanya latar solid. |
| 021 | R-12 | `layouts/auth/simple.blade.php:111` | `shadow-xl shadow-slate-200/40` pada kartu form. | Bayangan berat tidak proporsional untuk panel form internal. | Turunkan ke `shadow-sm` atau `ring-1`. |
| 022 | R-14 | `layouts/auth/simple.blade.php:62-84` | Tiga kartu fitur identik (ikon + judul + deskripsi) dengan struktur sama. | Grid kartu identik adalah filler layout; informasi tidak penting untuk tugas login. | Hapus blok, atau ganti dengan satu paragraf konteks produk. |
| 023 | R-19 | `layouts/auth/simple.blade.php:16-20` | Animasi `auth-float` pada tiga kartu. | Motion dekoratif tanpa tujuan; sudah ada `prefers-reduced-motion` (PASS), tetapi tetap tidak sesuai dial MOTION 1. | Hapus animasi. |
| 024 | R-06 | `livewire/dashboard.blade.php:21`; `livewire/probation/probation-monitor.blade.php:42`; `layouts/auth/simple.blade.php:43` | `uppercase tracking-wide` pada label kecil. | Uppercase + tracking lebar menurunkan keterbacaan label operasional. | Gunakan sentence case dengan `font-medium`. |
| 025 | C-2 | `header.blade.php:14-18` vs `sidebar.blade.php:14-43` | Nav desktop hanya berisi "Dashboard", sedangkan sidebar memiliki 9 item (Kasus, Persetujuan, Probation, Laporan, Master Data). | Navigasi tidak konsisten; fitur inti tersembunyi di desktop karena header menutupi sidebar. | Samakan sumber menu: render grup yang sama di header, atau hapus nav header dan andalkan sidebar. |
| 026 | C-2 | `livewire/reports/report-center.blade.php:38-42` | `flux:select disabled` menampilkan seluruh cabang tanpa `wire:model`, sementara user dibatasi cabangnya. | Menyesatkan: pengguna melihat cabang yang bukan haknya dan mengira bisa memilih. | Tampilkan hanya cabang yang diizinkan sebagai teks statis, atau aktifkan filter dengan opsi terbatas. |
| 027 | Copywriting | `livewire/auth/register.blade.php` (seluruh file), `forgot-password.blade.php`, `reset-password.blade.php`, `confirm-password.blade.php`, `verify-email.blade.php`, `login.blade.php`, `settings/*.blade.php`, `partials/settings-heading.blade.php`, `header.blade.php:76,84`, `sidebar.blade.php:15,78,86` | Campuran Inggris–Indonesia: "Create an account", "Email address", "Remember me", "Forgot your password?", "Log Out", "Settings", heading "Platform", "Appearance", "Update password". | Inkonsistensi bahasa pada satu alur; pengguna internal berbahasa Indonesia. | Seragamkan ke Bahasa Indonesia, termasuk label tombol dan heading settings. |
| 028 | C-2 | `livewire/auth/register.blade.php` | Halaman pendaftaran mandiri terbuka untuk publik. | Aplikasi perbankan internal tidak seharusnya menyediakan self-registration; alur ini membingungkan dan berisiko. | Nonaktifkan route registrasi atau sembunyikan tautan "Create an account". |
| 029 | C-2, R-31 | `sidebar.blade.php:22` | `auth()->user()->hasAnyRole(['Super Admin', 'Head of Legal', 'Direksi'])` ditulis ulang di view. | Duplikasi sumber otorisasi yang sudah tersedia sebagai `User::OVERSEER_ROLES`; rawan regresi saat daftar role berubah. | Gunakan konstanta/policy, mis. `@can('viewAny', ...)` atau helper `$user->isOverseer()`. |
| 030 | C-2 | `sidebar.blade.php:94-141` | Header mobile hanya berisi tombol sidebar dan avatar; tidak ada navigasi utama. | Pada layar kecil pengguna harus membuka drawer untuk setiap perpindahan halaman, dan tidak ada penanda halaman aktif. | Pastikan drawer memuat seluruh grup nav (saat ini hanya `x-layouts.app.sidebar` yang punya grup lengkap — verifikasi konsistensi). |

---

## Blok 3 — Quality Locks (LOW)

| No | Rule | Lokasi | Temuan | Alasan | Rekomendasi |
|---|---|---|---|---|---|
| 031 | R-29 | global | Empat keluarga netral bercampur: **zinc** (header/sidebar/role-manager), **neutral** (dashboard/case-workspace/master/app.css), **slate** (login/auth-simple/auth-header), **stone** (auth/card). Ditambah 9 aksen: blue, emerald, indigo, rose, sky, amber, violet, green, red. | Lebih dari tiga keluarga warna → UI terasa tidak satu sistem. | Tetapkan satu netral (mis. `zinc`) + satu aksen utama + warna semantik (success/warning/danger) saja. |
| 032 | R-05, C-3 | `dashboard.blade.php` (root, 18 baris); `layouts/auth/simple.blade.php:62-84` | `dashboard.blade.php` root masih skeleton `x-placeholder-pattern` 4 kotak; auth/simple memakai 3 kartu fitur template. | Komposisi template, bukan konten produk. | Hapus file root yang tidak terpakai; ganti blok fitur dengan konten nyata. |
| 033 | R-31 | repo | Tidak ada `DESIGN.md` atau catatan keputusan desain (palet, tipografi, dial). | Alasan di balik pilihan visual tidak terdokumentasi sehingga sulit dijaga konsisten. | Tambahkan catatan desain singkat di `docs/` (dial, palet, aturan komponen). |
| 034 | C-3 | `layouts/auth/card.blade.php`, `layouts/auth/split.blade.php`, `dashboard.blade.php` (root), `placeholder-pattern.blade.php` | File tidak direferensikan layout aktif (`components/layouts/auth.blade.php` hanya memanggil `x-layouts.auth.simple`). | Dead code menambah beban pemeliharaan dan menyebarkan pola desain usang. | Hapus setelah dipastikan tidak dipakai. |
| 035 | R-05 | `livewire/dashboard.blade.php:8` | `<flux:subheading>...{{ isset($summary) ? '' : '' }}.</flux:subheading>` — ekspresi no-op. | Kode sisa, tidak menghasilkan apa pun. | Hapus ekspresi. |
| 036 | R-29 | `livewire/master/role-manager.blade.php:74` | `border-zinc-200` sementara komponen lain memakai `neutral`. | Inkonsistensi token warna pada satu layar. | Samakan dengan token netral terpilih. |
| 037 | R-25 | `livewire/master/branch-manager.blade.php:41` | Empty state memakai `text-neutral-500`. | Kontras ≈4.6:1 (lulus tipis) tetapi tidak konsisten dengan rekomendasi kontras lainnya. | Naikkan ke `text-neutral-600`. |
| 038 | Copywriting | `components/action-message.blade.php` | `text-gray-600` dan default `__('Saved.')`. | Warna `gray` (keluarga ke-5) dan teks Inggris. | Gunakan token netral terpilih dan "Tersimpan." |
| 039 | C-4 | `partials/head.blade.php` | Tidak ada `meta description`, `theme-color`, atau tag Open Graph. | Tidak memengaruhi operasional, tetapi mengurangi kualitas presentasi/tab browser di perangkat mobile. | Tambahkan `theme-color` sesuai warna header. |
| 040 | R-16 | `livewire/auth/login.blade.php` | `class="w-full !h-11 !text-sm !font-semibold"` — override `!important`. | Override penting menandakan komponen dasar tidak dikonfigurasi dengan benar. | Gunakan `size="lg"` pada `flux:button`/`flux:input`. |
| 041 | R-16 | `livewire/auth/verify-email.blade.php:43` | Tombol raw `<button>` dengan styling manual, bukan `flux:button`. | Inkonsistensi komponen dan duplikasi style fokus. | Ganti dengan `flux:button`. |
| 042 | R-16 | `livewire/cases/case-workspace.blade.php:32-41` | Empat tombol header dengan bobot visual hampir sama (dua `filled`, satu `primary`, satu `danger`). | Tidak ada hierarki aksi utama; pengguna ragu tombol mana yang utama. | Tetapkan satu aksi primer, sisanya `outline`/`ghost`; `danger` hanya untuk aksi destruktif. |
| 043 | R-16 | `livewire/cases/case-table.blade.php:20` | Tombol utama di header halaman adalah "Reset Filter". | Focal point salah: aksi sekunder dipromosikan sebagai aksi utama. | Pindahkan "Reset Filter" ke area filter sebagai tombol sekunder. |
| 044 | C-2 | `livewire/cases/case-workspace.blade.php` (form unggah dokumen) | `<flux:input type="file" wire:model="document" />` tanpa `accept` dan tanpa pratinjau nama/ukuran file. | Pengguna tidak tahu format yang diterima dan tidak mendapat konfirmasi file terpilih. | Tambahkan `accept=".pdf,.jpg,.jpeg,.png"` dan tampilkan nama file terpilih. |
| 045 | C-4 | `livewire/reports/report-center.blade.php:50,55` | `target="_blank"` tanpa `rel="noopener"`. | Tab baru dapat mengakses `window.opener`; praktik keamanan standar terlewat. | Tambahkan `rel="noopener noreferrer"`. |

---

## Delivery Gate Report

| Blok | Status | Bukti |
|---|---|---|
| **1. Hard Gate** | **FAIL** | 16 temuan: R-30/R-38 halaman marketing Laravel (001), `class="dark"` statis di 5 layout (002), kontrol mati `href="#"` (006), em dash sistemik (009), kontras gagal di 4 lokasi (010, 011), state async tidak ada (012). |
| **2. Purpose-Gate** | **FAIL** | 14 temuan: gradient/glow (017), grid background (018), eyebrow capsule (019), glassmorphism ≥5 lapis (020), shadow berat (021), 3 kartu identik (022), animasi template (023). |
| **3. Liveliness** | **FAIL** | Tidak ada `wire:loading`/skeleton pada 10 view Livewire; chart tanpa empty state; `cursor: pointer` tidak ada di base layer CSS (014). |
| **4. Craftsmanship & Quality Locks** | **FAIL** | Palet 4 keluarga netral + 9 aksen (031); dead code 4 file (034); tidak ada catatan desain (033); 15 temuan kualitas komponen. |

**Kesimpulan gate:** keempat blok **FAIL**. UI/UX belum memenuhi standar `antislop`; prioritas perbaikan mengikuti urutan nomor pada Blok 1 sebelum Blok 2 dan 3.

---

## Cakupan File yang Diperiksa

| Kelompok | File |
|---|---|
| Layout | `components/layouts/app/header.blade.php`, `sidebar.blade.php`, `components/layouts/app.blade.php`, `layouts/app.blade.php`, `components/layouts/auth.blade.php`, `layouts/auth/simple.blade.php`, `layouts/auth/card.blade.php`, `layouts/auth/split.blade.php` |
| Livewire operasional | `livewire/dashboard.blade.php`, `livewire/cases/case-table.blade.php`, `livewire/cases/case-workspace.blade.php`, `livewire/cases/settlement-approval.blade.php`, `livewire/probation/probation-monitor.blade.php`, `livewire/reports/report-center.blade.php` |
| Livewire master | `livewire/master/branch-manager.blade.php`, `user-manager.blade.php`, `role-manager.blade.php`, `system-setting-manager.blade.php` |
| Livewire settings | `livewire/settings/security.blade.php`, `appearance.blade.php`, `profile.blade.php`, `password.blade.php`, `delete-user-form.blade.php`, `components/settings/layout.blade.php`, `partials/settings-heading.blade.php` |
| Auth | `livewire/auth/login.blade.php`, `register.blade.php`, `forgot-password.blade.php`, `reset-password.blade.php`, `confirm-password.blade.php`, `verify-email.blade.php` |
| Komponen | `components/app-logo.blade.php`, `app-logo-icon.blade.php`, `auth-header.blade.php`, `auth-session-status.blade.php`, `text-link.blade.php`, `placeholder-pattern.blade.php`, `action-message.blade.php`, `partials/head.blade.php` |
| Dokumen cetak | `reports/berita-acara.blade.php`, `reports/settlement-approval.blade.php` |
| Root & style | `welcome.blade.php`, `dashboard.blade.php`, `resources/css/app.css` |
| Flux | `flux/navlist/group.blade.php`, `flux/icon/layout-grid.blade.php` (sampel) |

Total: **45 file** diperiksa.

---

## Catatan Mode

Dokumen ini adalah keluaran **Mode AFTER** skill `antislop`. Tidak ada file source yang diubah. Perbaikan hanya dilakukan setelah pemilik proyek menyetujui nomor temuan tertentu; nomor yang tidak disebutkan tidak disentuh.
