<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memisahkan plafond (nilai awal pembiayaan), snapshot outstanding awal saat
 * kasus masuk penanganan legal, dan outstanding berjalan yang bersifat dinamis.
 *
 * - plafond_pokok / plafond_margin     : nilai pokok & margin awal pembiayaan.
 * - outstanding_awal_pokok / _margin   : sisa outstanding saat kasus mulai ditangani
 *                                        legal; tidak berubah sampai penanganan selesai.
 * - os_pokok / os_margin               : outstanding berjalan (plafond − akumulasi
 *                                        pembayaran sampai tanggal acuan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financing_cases', function (Blueprint $table) {
            $table->decimal('plafond_pokok', 18, 2)->nullable()->after('total_obligation');
            $table->decimal('plafond_margin', 18, 2)->nullable()->after('plafond_pokok');
            $table->decimal('outstanding_awal_pokok', 18, 2)->nullable()->after('plafond_margin');
            $table->decimal('outstanding_awal_margin', 18, 2)->nullable()->after('outstanding_awal_pokok');
        });

        // Data lama: anggap outstanding saat ini sebagai nilai awal (tanpa riwayat pembayaran).
        DB::table('financing_cases')->update([
            'plafond_pokok' => DB::raw('os_pokok'),
            'plafond_margin' => DB::raw('os_margin'),
            'outstanding_awal_pokok' => DB::raw('os_pokok'),
            'outstanding_awal_margin' => DB::raw('os_margin'),
        ]);
    }

    public function down(): void
    {
        Schema::table('financing_cases', function (Blueprint $table) {
            $table->dropColumn([
                'plafond_pokok',
                'plafond_margin',
                'outstanding_awal_pokok',
                'outstanding_awal_margin',
            ]);
        });
    }
};
