<?php

namespace App\Services;

use App\Models\ActionDocument;
use App\Models\ActionLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Menyimpan dokumen legal pada disk privat dan menyediakan akses via signed URL.
 */
class PrivateDocumentService
{
    public const DISK = 'private';

    /**
     * Menyimpan berkas bukti ke disk privat dan mencatatnya sebagai ActionDocument.
     */
    public function store(UploadedFile $file, ActionLog $actionLog, ?string $docType = null): ActionDocument
    {
        $actionLog->loadMissing('resolutionStrategy');
        $caseId = $actionLog->resolutionStrategy?->financing_case_id ?? 'misc';
        $path = $file->store("legal-documents/{$caseId}", self::DISK);

        return ActionDocument::create([
            'action_log_id' => $actionLog->id,
            'doc_type' => $docType ?? 'LAINNYA',
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
        ]);
    }

    /**
     * Membuat signed URL sementara untuk mengunduh/meninjau dokumen.
     */
    public function temporaryUrl(ActionDocument $document, int $minutes = 10): string
    {
        return URL::temporarySignedRoute(
            'documents.show',
            now()->addMinutes($minutes),
            ['document' => $document->id],
        );
    }

    /**
     * Berkas hanya disajikan bila benar-benar ada di disk; mencegah
     * UnexpectedValueException (file_size) dari Flysystem saat berkas hilang.
     */
    public function exists(ActionDocument $document): bool
    {
        return $document->file_path !== null
            && Storage::disk(self::DISK)->exists($document->file_path);
    }

    public function contents(ActionDocument $document): string
    {
        return (string) Storage::disk(self::DISK)->get($document->file_path);
    }

    public function delete(ActionDocument $document): void
    {
        if ($this->exists($document)) {
            Storage::disk(self::DISK)->delete($document->file_path);
        }

        $document->delete();
    }
}
