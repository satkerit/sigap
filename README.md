# SIGAP-BPRS

Sistem Informasi Gerak Aksi Penyelesaian Pembiayaan Bermasalah (SIGAP-BPRS) —
platform Legal Corporate BPRS untuk memonitoring gerak aksi penyelesaian
pembiayaan bermasalah, persetujuan *cut-loss*, pemantauan probation, dan
penilaian KPI. Referensi lengkap ada di [docs/blueprint_sigap.md](docs/blueprint_sigap.md).

## Stack

| Komponen | Versi |
| :--- | :--- |
| PHP | 8.4+ |
| Laravel | 13.x |
| Livewire + Volt + Flux | 4.x / 1.x / 2.x |
| Tailwind CSS + Vite + Alpine.js | 4.x / 6.x / 3.x |
| PostgreSQL | 18+ |
| Redis | 7.x (cache, session, queue) |
| Laravel Fortify | 2FA & Passkeys |

## Prasyarat

- PHP 8.4 dengan ekstensi `pdo_pgsql`, `mbstring`, `intl`, `gd`, `zip`.
- Composer 2, Node.js 20+ / npm 10+.
- PostgreSQL 18+ dan Redis yang berjalan.
- Windows (Laragon) maupun Linux (Nginx + PHP-FPM) didukung.

## Instalasi (lokal)

```bash
composer install
copy .env.example .env          # Linux/macOS: cp .env.example .env
php artisan key:generate
```

Siapkan database kosong `sigap_bprs`, lalu sesuaikan `DB_*` dan `REDIS_*` pada
`.env`. Setelah itu:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm install
npm run build                   # atau `npm run dev` saat pengembangan
```

## Konfigurasi `.env` penting

| Variabel | Nilai | Keterangan |
| :--- | :--- | :--- |
| `APP_ENV` | `local` / `production` | `production` mematikan debug. |
| `APP_URL` | `https://sigap.example.id` | Wajib HTTPS di produksi. |
| `DB_CONNECTION` | `pgsql` | PostgreSQL. |
| `SESSION_DRIVER` | `redis` | Sesi terpusat. |
| `CACHE_STORE` | `redis` | Cache & rate limiter login. |
| `QUEUE_CONNECTION` | `redis` | Antrean notifikasi. |
| `MAIL_MAILER` | `log` (dev) / `smtp` (prod) | Mailpit `127.0.0.1:1025` untuk uji. |
| `ACTIVITYLOG_CLEAN_AFTER_DAYS` | `1825` | Retensi audit log (hari). |

## Akun default (hasil seeder)

Semua akun memakai kata sandi awal `password` — **wajib diganti** setelah login
pertama.

| Peran | Email | Cabang |
| :--- | :--- | :--- |
| Super Admin | `superadmin@sigap.test` | Semua |
| Head of Legal | `headlegal@sigap.test` | Semua |
| Legal Officer | `legal.jkt@sigap.test` | KC-JKT |
| Legal Officer | `legal.bdg@sigap.test` | KC-BDG |
| Pincab | `pincab.jkt@sigap.test` | KC-JKT |
| Direksi / Komite | `direksi@sigap.test` | Semua |

## Menjalankan aplikasi (pengembangan)

```bash
php artisan serve               # atau buka http://sigap.test via Laragon
npm run dev                     # aset HMR
php artisan schedule:work       # scheduler (pengganti cron di lokal)
php artisan queue:work          # worker antrean notifikasi
```

## Deployment produksi

### 1. Konfigurasi & aset (T8.1)

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate        # hanya saat instalasi pertama
php artisan migrate --force
php artisan storage:link
npm ci && npm run build
php artisan optimize            # cache config, route, view, event
```

Hak akses direktori tulis (Linux):

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

Contoh virtual host Nginx:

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

Alternatif FrankenPHP (tanpa PHP-FPM):

```bash
frankenphp php-server --root public --threads 4
# atau lewat Caddyfile: frankenphp run
```

Aset ter-hash di `public/build` di-cache lama oleh web server; jalankan
`php artisan optimize:clear` setiap kali menarik rilis baru yang menyentuh
konfigurasi/route/view.

### 2. Cron & worker antrean (T8.2)

Cron memicu scheduler tiap menit (satu baris saja):

```cron
* * * * * cd /var/www/sigap && php artisan schedule:run >> /dev/null 2>&1
```

Tugas terjadwal yang aktif:

| Jadwal | Perintah | Fungsi |
| :--- | :--- | :--- |
| 01:00 harian | `cbs:sync` | Sinkronisasi portofolio dari CBS. |
| 07:00 harian | `sla:remind` | Pengingat H-3 sidang & jatuh tempo somasi. |
| 02:00 tgl 1 | `activitylog:clean --force` | Retensi audit log. |

Worker antrean dengan Supervisor (`/etc/supervisor/conf.d/sigap.conf`):

```ini
[program:sigap-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/sigap/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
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
```

Setelah deploy kode baru, muat ulang worker: `php artisan queue:restart`.

**Windows (Laragon produksi/internal):** jalankan scheduler via Task Scheduler
(`php artisan schedule:run`, pemicu tiap 1 menit) dan worker via NSSM
(`nssm install sigap-worker "php" "artisan queue:work redis"`).

### 3. Backup & retensi (T8.3)

Backup database (format custom, siap `pg_restore`):

```bash
pg_dump -h 127.0.0.1 -U postgres -Fc sigap_bprs \
  > /backup/sigap_bprs_$(date +%F_%H%M).dump
```

Restore:

```bash
pg_restore -h 127.0.0.1 -U postgres -d sigap_bprs --clean --if-exists \
  /backup/sigap_bprs_2026-12-02_0100.dump
```

- Jadwalkan `pg_dump` harian (retensi dump ±30 hari) dan simpan salinan di luar
  server (object storage/NAS), bukan hanya di mesin aplikasi.
- Ikut sertakan dokumen legal di `storage/app/private` dalam strategi backup
  (mis. `rsync` harian) karena tidak tersimpan di database.
- Retensi audit log diatur `ACTIVITYLOG_CLEAN_AFTER_DAYS` (default 1825 hari);
  pembersihan otomatis dijalankan oleh tugas terjadwal `activitylog:clean`.

Uji pulih (restore) minimal sekali per kuartal untuk memastikan backup valid.

## Pengujian & kualitas

```bash
php artisan optimize:clear       # WAJIB: cache config menimpa env phpunit.xml
php vendor/bin/pint --test       # cek gaya kode (Laravel Pint)
php vendor/bin/phpunit           # seluruh test (feature + unit)
```

Test memakai koneksi SQLite in-memory (lihat `phpunit.xml`), terpisah dari data
pengembangan/produksi. Selalu jalankan `php artisan optimize:clear` lebih dulu —
bila cache konfigurasi produksi masih aktif, nilai `phpunit.xml` (SQLite,
queue `sync`) akan tertimpa konfigurasi produksi dan test bisa gagal.

## Perintah artisan rujukan cepat

| Perintah | Fungsi |
| :--- | :--- |
| `php artisan migrate:fresh --seed` | Bangun ulang skema + data demo. |
| `php artisan cbs:sync` | Sinkronisasi portofolio CBS manual. |
| `php artisan sla:remind --days=3` | Kirim pengingat SLA manual. |
| `php artisan activitylog:clean --force` | Bersihkan audit log lama. |
| `php artisan optimize` / `optimize:clear` | Pasang / bersihkan cache produksi. |
| `php artisan queue:restart` | Muat ulang worker setelah deploy. |
