# DESIGN.md - Catatan Keputusan Desain SIGAP-BPRS

Dokumen ini mencatat keputusan visual yang dipakai lintas layar agar tampilan tetap konsisten. Rujukan aturan: skill `antislop` (R-01..R-40) dan audit `audit_ui_antislop_2026-12-03.md`.

## Design Read

Konsol manajemen kasus internal BPR Syariah untuk Legal Officer, approver, dan admin. Bahasa Indonesia operasional, kepadatan informasi tinggi, tanpa dekorasi pemasaran.

## Three Dials

| Dial | Nilai | Konsekuensi |
|---|---|---|
| ENERGY | 1 | Tanpa aksen mencolok, tanpa gradien dekoratif, tanpa emoji. |
| RHYTHM | 1 | Spasi seragam (`gap-6` antar blok, `space-y-4`/`space-y-6` dalam form), tanpa ritme dramatis. |
| MOTION | 1 | Hanya transisi status bawaan Flux; tanpa animasi masuk, float, atau parallax. |

## Palet

- **Netral (core):** `neutral-50..950` + `white`. Semua teks sekunder `text-neutral-600 dark:text-neutral-400` (kontras >= 4.5:1).
- **Aksen (1):** `sky-600` untuk elemen data/visual (grafik, penanda status proses) dan `sky-50/sky-700` untuk penekanan ringan.
- **Status semantik:** `amber` (perlu tindakan), `emerald` (`text-emerald-700 dark:text-emerald-400`), `rose-700` untuk kegagalan/penolakan, `violet` hanya untuk status Probation.
- Dilarang: `slate`, `zinc`, `gray` di view aplikasi; `sky-400`/`neutral-400` untuk teks body.

## Tipografi

- Font: Instrument Sans (400/500/600). Bobot 600 hanya untuk judul dan angka kunci.
- Tanpa `uppercase` + `tracking-wide`. Label grup memakai `text-xs font-medium`.
- Angka uang: `Rp 1.234.567` (pemisah titik, tanpa desimal).

## Radius dan Elevasi

- Radius: `rounded-lg` untuk kartu dan input, `rounded-md` untuk elemen kecil. `rounded-full` hanya untuk badge/capsule yang memang berbentuk pil.
- Bayangan hanya untuk elevasi nyata (modal, dropdown). Kartu memakai border `border-neutral-200 dark:border-neutral-700`, bukan bayangan.
- Tanpa `backdrop-blur`, glass, glow, dan grid background.

## Aturan Komponen

- Tombol: satu `variant="primary"` per area aksi. Aksi sekunder `outline`/`subtle`, aksi destruktif `danger` selalu disertai `wire:confirm`. Aksi async memakai `wire:loading.attr="disabled"` + `wire:target`.
- Tabel: `aria-sort` pada kolom terurut, empty state menyebut sebab dan aksi berikutnya.
- Placeholder data kosong: `-` (bukan em dash/garis panjang).
- Format tanggal: `translatedFormat('d M Y')`, lokasi `id`.
- Nama aplikasi: `SIGAP-BPRS`; identitas lembaga: BPRS Batimakmur Indah ditampilkan sebagai deskripsi, bukan judul.
- Autentikasi: akun dibuat administrator, tidak ada pendaftaran mandiri.
