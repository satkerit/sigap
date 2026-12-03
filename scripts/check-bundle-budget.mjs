#!/usr/bin/env node
/**
 * Pemeriksa anggaran bundel (bundle budget check).
 *
 * Membaca `public/build/manifest.json` hasil `vite build`, lalu memastikan
 * ukuran aset tetap di bawah anggaran. Dijalankan otomatis setelah
 * `npm run build`, dan keluar dengan kode 1 bila ada pelanggaran agar regresi
 * ukuran bundel ketahuan lebih awal.
 */
import { existsSync, readFileSync, statSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const BUILD_DIR = join(ROOT, 'public', 'build');
const MANIFEST = join(BUILD_DIR, 'manifest.json');

const KiB = 1024;

/** Anggaran ukuran (byte). Sesuaikan secara sadar bila memang disengaja. */
const BUDGET = {
    totalJs: 120 * KiB,
    totalCss: 420 * KiB,
    perChunkJs: 80 * KiB,
    entryJs: 24 * KiB,
};

/** Aset yang tidak boleh ikut dibundel — harus dimuat dari luar (CDN). */
const FORBIDDEN_ASSETS = [
    {
        pattern: /apexcharts/i,
        reason: 'ApexCharts harus dimuat dari CDN (externalize), bukan dibundel.',
    },
];

const human = (bytes) => `${(bytes / KiB).toFixed(1)} KiB`;

if (!existsSync(MANIFEST)) {
    console.error('manifest.json tidak ditemukan. Jalankan `npm run build` terlebih dahulu.');
    process.exit(1);
}

const manifest = JSON.parse(readFileSync(MANIFEST, 'utf8'));

// Kumpulkan berkas unik dari manifest (entri utama maupun potongan dinamis).
const assets = new Map();

for (const value of Object.values(manifest)) {
    if (value && typeof value === 'object' && typeof value.file === 'string') {
        assets.set(value.file, value);
    }
}

const rows = [];
const violations = [];
let totalJs = 0;
let totalCss = 0;

for (const [file, meta] of assets) {
    const absolute = join(BUILD_DIR, file);

    if (!existsSync(absolute)) {
        continue;
    }

    const raw = statSync(absolute).size;
    const gzip = gzipSync(readFileSync(absolute)).length;
    const isJs = file.endsWith('.js');
    const isCss = file.endsWith('.css');

    if (isJs) {
        totalJs += raw;
    }

    if (isCss) {
        totalCss += raw;
    }

    rows.push({ file, raw, gzip });

    for (const rule of FORBIDDEN_ASSETS) {
        if (rule.pattern.test(file)) {
            violations.push(`Aset terlarang "${file}": ${rule.reason}`);
        }
    }

    if (isJs && raw > BUDGET.perChunkJs) {
        violations.push(`Potongan JS "${file}" ${human(raw)} melebihi anggaran ${human(BUDGET.perChunkJs)}.`);
    }

    if (isJs && meta.isEntry && raw > BUDGET.entryJs) {
        violations.push(`Entri JS "${file}" ${human(raw)} melebihi anggaran ${human(BUDGET.entryJs)}.`);
    }
}

if (totalJs > BUDGET.totalJs) {
    violations.push(`Total JS ${human(totalJs)} melebihi anggaran ${human(BUDGET.totalJs)}.`);
}

if (totalCss > BUDGET.totalCss) {
    violations.push(`Total CSS ${human(totalCss)} melebihi anggaran ${human(BUDGET.totalCss)}.`);
}

const line = '-'.repeat(74);

console.log('\nAnggaran bundel');
console.log(line);
console.log(`${'Aset'.padEnd(44)}${'Mentah'.padStart(14)}${'Gzip'.padStart(16)}`);
console.log(line);

for (const row of rows.sort((a, b) => b.raw - a.raw)) {
    console.log(`${row.file.padEnd(44)}${human(row.raw).padStart(14)}${human(row.gzip).padStart(16)}`);
}

console.log(line);
console.log(`${'Total JS'.padEnd(44)}${human(totalJs).padStart(14)} / ${human(BUDGET.totalJs)}`);
console.log(`${'Total CSS'.padEnd(44)}${human(totalCss).padStart(14)} / ${human(BUDGET.totalCss)}`);
console.log('');

if (violations.length > 0) {
    console.error('Anggaran bundel terlampaui:');

    for (const violation of violations) {
        console.error(`  - ${violation}`);
    }

    process.exit(1);
}

console.log('Anggaran bundel terpenuhi.');
