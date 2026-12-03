<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    /**
     * Nilai awal pengaturan sistem. Seeder bersifat idempoten dan tidak
     * menimpa nilai yang sudah diubah administrator.
     */
    public function run(): void
    {
        foreach ($this->settings() as $setting) {
            SystemSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                $setting,
            );
        }
    }

    /**
     * @return list<array{group: string, key: string, label: string, value: string, type: string, description: ?string}>
     */
    private function settings(): array
    {
        return [
            // Identitas aplikasi.
            ['group' => SystemSetting::GROUP_IDENTITY, 'key' => 'app.name', 'label' => 'Nama Aplikasi', 'value' => 'SIGAP-BPRS', 'type' => 'string', 'description' => 'Nama lengkap aplikasi yang tampil pada judul halaman dan kop dokumen.'],
            ['group' => SystemSetting::GROUP_IDENTITY, 'key' => 'app.short_name', 'label' => 'Singkatan Aplikasi', 'value' => 'SIGAP', 'type' => 'string', 'description' => 'Singkatan yang dipakai pada logo dan label ringkas.'],
            ['group' => SystemSetting::GROUP_IDENTITY, 'key' => 'company.name', 'label' => 'Nama Bank', 'value' => 'BPR Syariah', 'type' => 'string', 'description' => 'Nama institusi pada kop dokumen resmi.'],
            ['group' => SystemSetting::GROUP_IDENTITY, 'key' => 'company.address', 'label' => 'Alamat Kantor Pusat', 'value' => '', 'type' => 'text', 'description' => 'Alamat lengkap untuk kop dokumen.'],
            ['group' => SystemSetting::GROUP_IDENTITY, 'key' => 'company.phone', 'label' => 'Telepon', 'value' => '', 'type' => 'string', 'description' => 'Nomor telepon kantor pusat.'],
            ['group' => SystemSetting::GROUP_IDENTITY, 'key' => 'company.email', 'label' => 'Email', 'value' => '', 'type' => 'email', 'description' => 'Email resmi unit legal corporate.'],

            // Parameter SLA & bisnis.
            ['group' => SystemSetting::GROUP_SLA, 'key' => 'sla.reminder_days', 'label' => 'Pengingat Agenda (hari)', 'value' => '3', 'type' => 'integer', 'description' => 'Jarak hari sebelum jadwal sidang atau jatuh tempo somasi untuk mengirim pengingat.'],
            ['group' => SystemSetting::GROUP_SLA, 'key' => 'sla.initial_response_days', 'label' => 'Batas Respons Awal (hari)', 'value' => '7', 'type' => 'integer', 'description' => 'Batas waktu penanganan awal setelah kasus ditugaskan.'],
            ['group' => SystemSetting::GROUP_SLA, 'key' => 'sla.probation_months', 'label' => 'Masa Pemantauan Probation (bulan)', 'value' => '6', 'type' => 'integer', 'description' => 'Lama pemantauan angsuran sebelum kasus dinyatakan sehat.'],
            ['group' => SystemSetting::GROUP_SLA, 'key' => 'sla.aging_warning_days', 'label' => 'Ambang Peringatan Aging (hari)', 'value' => '90', 'type' => 'integer', 'description' => 'Ambang hari tunggakan yang memicu peringatan pada dasbor.'],

            // Kebijakan keamanan.
            ['group' => SystemSetting::GROUP_SECURITY, 'key' => 'security.password_min_length', 'label' => 'Panjang Minimum Kata Sandi', 'value' => '8', 'type' => 'integer', 'description' => 'Jumlah karakter minimum untuk kata sandi pengguna.'],
            ['group' => SystemSetting::GROUP_SECURITY, 'key' => 'security.session_lifetime_minutes', 'label' => 'Masa Berlaku Sesi (menit)', 'value' => '120', 'type' => 'integer', 'description' => 'Batas waktu tidak aktif sebelum sesi berakhir.'],
            ['group' => SystemSetting::GROUP_SECURITY, 'key' => 'security.max_login_attempts', 'label' => 'Percobaan Login Maksimum', 'value' => '5', 'type' => 'integer', 'description' => 'Jumlah percobaan login sebelum akun dibatasi sementara.'],
            ['group' => SystemSetting::GROUP_SECURITY, 'key' => 'security.force_2fa_roles', 'label' => 'Role Wajib 2FA', 'value' => 'Head of Legal, Direksi', 'type' => 'string', 'description' => 'Daftar role yang wajib mengaktifkan autentikasi dua faktor, dipisahkan koma.'],

            // Format dokumen & penomoran.
            ['group' => SystemSetting::GROUP_DOCUMENTS, 'key' => 'document.number_prefix', 'label' => 'Prefiks Nomor Dokumen', 'value' => 'SGL', 'type' => 'string', 'description' => 'Prefiks awal seluruh nomor dokumen.'],
            ['group' => SystemSetting::GROUP_DOCUMENTS, 'key' => 'document.cutloss_format', 'label' => 'Format Nomor Cut-Loss', 'value' => '{prefix}/CL/{account}/{year}', 'type' => 'string', 'description' => 'Placeholder: {prefix}, {code}, {account}, {year}, {month}, {day}.'],
            ['group' => SystemSetting::GROUP_DOCUMENTS, 'key' => 'document.berita_acara_format', 'label' => 'Format Nomor Berita Acara', 'value' => '{prefix}/BA/{account}/{year}', 'type' => 'string', 'description' => 'Placeholder: {prefix}, {code}, {account}, {year}, {month}, {day}.'],
            ['group' => SystemSetting::GROUP_DOCUMENTS, 'key' => 'document.date_format', 'label' => 'Format Tanggal Dokumen', 'value' => 'd F Y', 'type' => 'string', 'description' => 'Format tanggal gaya PHP yang dipakai pada dokumen PDF.'],
        ];
    }
}
