<?php

namespace Tests\Feature;

use App\Models\ActionDocument;
use App\Models\FinancingCase;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PrivateDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake(PrivateDocumentService::DISK);
    }

    private function documentUrlWithOverseer(ActionDocument $document): string
    {
        FinancingCase::query()->findOrFail($document->actionLog->resolutionStrategy->financing_case_id);

        $user = User::factory()->create(['branch_id' => null]);
        $user->assignRole('Head of Legal');
        $this->actingAs($user);

        return URL::temporarySignedRoute('documents.show', now()->addMinutes(5), ['document' => $document->id]);
    }

    public function test_berkas_hilang_mengembalikan_404_bukan_error_server(): void
    {
        // Factory membuat path tanpa berkas fisik, sama seperti data demo.
        $document = ActionDocument::factory()->create();
        Storage::disk(PrivateDocumentService::DISK)->assertMissing($document->file_path);

        $this->get($this->documentUrlWithOverseer($document))->assertNotFound();
    }

    public function test_berkas_ada_dapat_diunduh(): void
    {
        $document = ActionDocument::factory()->create();
        Storage::disk(PrivateDocumentService::DISK)->put($document->file_path, '%PDF-1.4 dummy');

        $this->get($this->documentUrlWithOverseer($document))->assertOk();
    }
}
