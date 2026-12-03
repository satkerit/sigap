<div align="center">

# SIGAP-BPRS

**Sistem Informasi Gerak Aksi Penyelesaian Pembiayaan Bermasalah**

Platform Legal Corporate untuk BPRS dalam memonitor penyelesaian pembiayaan bermasalah, persetujuan *cut-loss*, pemantauan probation, dan evaluasi kinerja penagihan.

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Livewire](https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-18%2B-4169E1?logo=postgresql&logoColor=white)](https://www.postgresql.org)
[![License](https://img.shields.io/badge/License-Internal-64748B)](#lisensi)

</div>

---

## Tentang Proyek

**SIGAP-BPRS** membantu tim Legal, Pincab, dan Direksi/Komite mengelola siklus hidup penyelesaian pembiayaan bermasalah secara terstruktur — dari pemantauan kasus, strategi penyelesaian, approval settlement, hingga pelaporan dan audit trail.

> Referensi fungsional lengkap: [`docs/blueprint_sigap.md`](docs/blueprint_sigap.md)

## Fitur Utama

| Modul | Deskripsi |
| :--- | :--- |
| **Dashboard** | Ringkasan operasional dan metrik kunci penanganan kasus. |
| **Manajemen Kasus** | Daftar kasus, workspace detail kasus, timeline aksi, dan dokumen pendukung. |
| **Settlement & Approval** | Pengajuan penyelesaian/cut-loss dengan alur persetujuan bertingkat. |
| **Probation Monitor** | Pemantauan kepatuhan pembayaran pasca-restrukturisasi/settlement. |
| **Laporan & Ekspor** | Ekspor Excel kasus & performa legal, PDF settlement, dan berita acara. |
| **Master Data** | Manajemen cabang, pengguna, role/permission, dan pengaturan sistem. |
| **Sinkronisasi CBS** | Command `cbs:sync` untuk menarik portofolio dari Core Banking System. |
| **SLA & Notifikasi** | Pengingat otomatis H-3 sidang/jatuh tempo somasi via `sla:remind`. |
| **Audit & Keamanan** | Activity log, RBAC (Spatie Permission), Fortify 2FA/Passkeys, dokumen privat. |

## Tech Stack

| Layer | Teknologi |
| :--- | :--- |
| **Backend** | PHP 8.2+, Laravel 13, Fortify |
| **Frontend** | Livewire 4, Volt, Flux 2, Alpine.js, Tailwind CSS 4 |
| **Build** | Vite 6 |
| **Database** | PostgreSQL 18+ |
| **Cache / Queue / Session** | Database (PostgreSQL) |
| **Paket Kunci** | `spatie/laravel-permission`, `spatie/laravel-activitylog`, `maatwebsite/excel`, `barryvdh/laravel-dompdf` |
| **Testing** | PHPUnit 11, Laravel Pint |

## Mulai Cepat

### Prasyarat

- PHP 8.2+ dengan ekstensi `pdo_pgsql`, `mbstring`, `intl`, `gd`, `zip`
- Composer 2
- Node.js 20+ dan npm 10+
- PostgreSQL 18+

### Instalasi Lokal

```bash
# 1. Install dependency
composer install
npm install

# 2. Siapkan environment
copy .env.example .env          # Linux/macOS: cp .env.example .env
php artisan key:generate

# 3. Konfigurasi DB_* di .env, lalu:
php artisan migrate:fresh --seed
php artisan storage:link

# 4. Jalankan aplikasi
npm run dev                     # Vite HMR
php artisan serve               # http://127.0.0.1:8000
```

Untuk lingkungan pengembangan yang aktif, jalankan juga scheduler dan queue worker:

```bash
php artisan schedule:work
php artisan queue:work
```

## Konfigurasi Environment

Variabel `.env` yang penting diperhatikan:

| Variabel | Contoh | Keterangan |
| :--- | :--- | :--- |
| `APP_ENV` | `local` / `production` | `production` menonaktifkan debug. |
| `APP_URL` | `https://sigap.example.id` | Gunakan HTTPS di produksi. |
| `DB_CONNECTION` | `pgsql` | Database utama PostgreSQL. |
| `SESSION_DRIVER` | `database` | Sesi tersimpan di PostgreSQL. |
| `CACHE_STORE` | `database` | Cache dan rate limiter berbasis database. |
| `QUEUE_CONNECTION` | `database` | Antrean job/notifikasi berbasis database. |
| `MAIL_MAILER` | `log` / `smtp` | `log` untuk dev, `smtp` untuk produksi. |
| `ACTIVITYLOG_CLEAN_AFTER_DAYS` | `1825` | Retensi audit log (hari). |

## Akun Default (Seeder)

> Semua akun menggunakan password awal `password` — **wajib diganti** setelah login pertama.

| Peran | Email | Cakupan |
| :--- | :--- | :--- |
| Super Admin | `superadmin@sigap.test` | Semua cabang |
| Head of Legal | `headlegal@sigap.test` | Semua cabang |
| Legal Officer | `legal.jkt@sigap.test` | KC-JKT |
| Legal Officer | `legal.bdg@sigap.test` | KC-BDG |
| Pincab | `pincab.jkt@sigap.test` | KC-JKT |
| Direksi / Komite | `direksi@sigap.test` | Semua cabang |

## Deployment Produksi

<details>
<summary><strong>Build & Optimasi</strong></summary>

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate        # hanya instalasi pertama
php artisan migrate --force
php artisan storage:link
npm ci && npm run build
php artisan optimize
```

Hak akses direktori tulis (Linux):

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

> Jalankan `php artisan optimize:clear` setiap menarik rilis baru yang mengubah konfigurasi/route/view.

</details>

<details>
<summary><strong>Nginx / FrankenPHP</strong></summary>

Contoh Nginx:

```nginx
server {
    listen 443 ssl;
    server_name sigap.example.id;
    root /var/www/sigap/public;

    index index.php;
    charset utf-8;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }
    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

Alternatif FrankenPHP:

```bash
frankenphp php-server --root public --threads 4
```

</details>

<details>
<summary><strong>Scheduler, Queue, & Worker</strong></summary>

Cron (1 baris):

```cron
* * * * * cd /var/www/sigap && php artisan schedule:run >> /dev/null 2>&1
```

Tugas terjadwal:

| Jadwal | Perintah | Fungsi |
| :--- | :--- | :--- |
| 01:00 harian | `cbs:sync` | Sinkronisasi portofolio CBS. |
| 07:00 harian | `sla:remind` | Pengingat H-3 sidang & jatuh tempo somasi. |
| 02:00 tgl 1 | `activitylog:clean --force` | Retensi audit log. |

Supervisor worker (`/etc/supervisor/conf.d/sigap.conf`):

```ini
[program:sigap-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/sigap/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/sigap/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
php artisan queue:restart       # setelah deploy kode baru
```

**Windows (Laragon/internal):** gunakan Task Scheduler untuk `schedule:run` tiap 1 menit, dan NSSM untuk worker: `nssm install sigap-worker "php" "artisan queue:work database --sleep=3 --tries=3 --max-time=3600"`.

</details>

<details>
<summary><strong>Backup & Retensi</strong></summary>

Backup database:

```bash
pg_dump -h 127.0.0.1 -U postgres -Fc sigap_bprs \
  > /backup/sigap_bprs_$(date +%F_%H%M).dump
```

Restore:

```bash
pg_restore -h 127.0.0.1 -U postgres -d sigap_bprs --clean --if-exists \
  /backup/sigap_bprs_YYYY-MM-DD_HHMM.dump
```

- Simpan dump harian (retensi ±30 hari) dan salinan off-site (object storage/NAS).
- Sertakan `storage/app/private` dalam backup karena dokumen legal tidak berada di database.
- Retensi audit log dikontrol `ACTIVITYLOG_CLEAN_AFTER_DAYS` (default 1825 hari).
- Lakukan uji restore minimal sekali per kuartal.

</details>

## Pengujian & Kualitas Kode

```bash
php artisan optimize:clear       # wajib sebelum test jika ada config cache
php vendor/bin/pint --test       # gaya kode Laravel Pint
php vendor/bin/phpunit           # seluruh test
```

> Test berjalan di SQLite in-memory (lihat `phpunit.xml`), terisolasi dari data dev/produksi. Jalankan `optimize:clear` sebelum test agar cache konfigurasi produksi tidak menimpa environment testing.

## Perintah Artisan Berguna

| Perintah | Fungsi |
| :--- | :--- |
| `php artisan migrate:fresh --seed` | Bangun ulang skema + data demo. |
| `php artisan cbs:sync` | Sinkronisasi portofolio CBS manual. |
| `php artisan sla:remind --days=3` | Kirim pengingat SLA manual. |
| `php artisan activitylog:clean --force` | Bersihkan audit log lama. |
| `php artisan optimize` / `optimize:clear` | Pasang / bersihkan cache. |
| `php artisan queue:restart` | Muat ulang worker setelah deploy. |

## Struktur Dokumentasi

| Dokumen | Isi |
| :--- | :--- |
| [`docs/blueprint_sigap.md`](docs/blueprint_sigap.md) | Blueprint produk, proses bisnis, ERD, dan arsitektur. |
| [`docs/DESIGN.md`](docs/DESIGN.md) | Catatan desain sistem/UI. |
| [`docs/audit_sigap_2026-12-02.md`](docs/audit_sigap_2026-12-02.md) | Audit aplikasi. |
| [`docs/audit_ui_antislop_2026-12-03.md`](docs/audit_ui_antislop_2026-12-03.md) | Audit UI anti-slop. |

## Lisensi

Proyek ini bersifat **internal** untuk kebutuhan operasional BPRS. Penggunaan dan distribusi mengikuti kebijakan organisasi pemilik repositori.
