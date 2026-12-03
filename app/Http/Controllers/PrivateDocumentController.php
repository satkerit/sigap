<?php

namespace App\Http\Controllers;

use App\Models\ActionDocument;
use App\Services\PrivateDocumentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan dokumen legal privat hanya melalui signed route setelah verifikasi hak akses.
 */
class PrivateDocumentController extends Controller
{
    public function __construct(private readonly PrivateDocumentService $documents) {}

    public function __invoke(ActionDocument $document): StreamedResponse
    {
        $document->loadMissing('actionLog.resolutionStrategy.financingCase');

        $case = $document->actionLog?->resolutionStrategy?->financingCase;

        // Wajib punya hak lihat atas kasus terkait (batasan cabang/role).
        abort_if($case === null, 404);
        Gate::authorize('view', $case);

        // Berkas bisa hilang (mis. data demo/seed tanpa berkas fisik di disk).
        abort_unless($this->documents->exists($document), 404, 'Berkas dokumen tidak ditemukan.');

        return Storage::disk(PrivateDocumentService::DISK)->response(
            $document->file_path,
            $document->file_name,
            ['Cache-Control' => 'no-store, no-cache, must-revalidate'],
            'inline',
        );
    }
}
