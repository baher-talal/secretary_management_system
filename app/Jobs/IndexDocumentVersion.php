<?php

namespace App\Jobs;

use App\Models\DocumentVersion;
use App\Services\FileStore;
use App\Services\TextExtractor;
use Illuminate\Foundation\Bus\Dispatchable;

/** Extracts searchable text from an uploaded file (run after the response, no queue worker required). */
class IndexDocumentVersion
{
    use Dispatchable;

    public function __construct(public int $versionId)
    {
    }

    public function handle(): void
    {
        $version = DocumentVersion::find($this->versionId);
        if (! $version) return;

        try {
            $version->update(['content_text' => TextExtractor::extract(FileStore::contents($version), $version->original_name)]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
