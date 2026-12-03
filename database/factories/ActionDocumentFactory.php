<?php

namespace Database\Factories;

use App\Models\ActionDocument;
use App\Models\ActionLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActionDocument>
 */
class ActionDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileName = fake()->bothify('dokumen-####.pdf');

        return [
            'action_log_id' => ActionLog::factory(),
            'doc_type' => fake()->randomElement(['SURAT', 'BERITA_ACARA', 'FOTO', 'PUTUSAN', 'BUKTI_BAYAR']),
            'file_name' => $fileName,
            'file_path' => 'legal-documents/'.fake()->date('Y/m').'/'.$fileName,
        ];
    }
}
