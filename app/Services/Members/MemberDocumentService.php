<?php

namespace App\Services\Members;

use App\Models\MemberDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class MemberDocumentService
{
    private const MAX_SIZE = 10485760;

    private const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public function upload(int $userId, string $type, UploadedFile $file): MemberDocument
    {
        if (!$file->isValid()) {
            throw new InvalidArgumentException('Invalid uploaded file.');
        }

        if ($file->getSize() > self::MAX_SIZE) {
            throw new InvalidArgumentException('File exceeds 10 MB.');
        }

        $mime = $file->getMimeType();

        if (!in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Unsupported document type.');
        }

        if (!preg_match('/^[a-zA-Z0-9_-]{2,80}$/', $type)) {
            throw new InvalidArgumentException('Invalid document type.');
        }

        $path = $file->store("private/member-documents/{$userId}", 'local');

        if (!$path) {
            throw new InvalidArgumentException('Unable to store document.');
        }

        try {
            return DB::transaction(function () use ($userId, $type, $file, $mime, $path) {
                return MemberDocument::create([
                    'user_id' => $userId,
                    'document_type' => $type,
                    'disk' => 'local',
                    'storage_path' => $path,
                    'original_name' => mb_substr(
                        basename($file->getClientOriginalName()),
                        0,
                        255
                    ),
                    'mime_type' => $mime,
                    'file_size' => $file->getSize(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'status' => 'pending',
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    public function review(
        int $documentId,
        int $reviewerId,
        string $decision,
        ?string $notes = null
    ): MemberDocument {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Invalid document decision.');
        }

        return DB::transaction(function () use (
            $documentId,
            $reviewerId,
            $decision,
            $notes
        ) {
            $document = MemberDocument::query()
                ->lockForUpdate()
                ->findOrFail($documentId);

            if ($document->status !== 'pending') {
                throw new InvalidArgumentException(
                    'Only pending documents can be reviewed.'
                );
            }

            $document->update([
                'status' => $decision,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            return $document->refresh();
        });
    }
}
