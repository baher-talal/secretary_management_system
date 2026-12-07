<?php

namespace App\Console\Commands;

use App\Jobs\IndexDocumentVersion;
use App\Models\DocumentVersion;
use Illuminate\Console\Command;

/** Re-extract the searchable/viewable text of document versions (e.g. after adding support for a new file type such as xlsx). */
class ReindexDocuments extends Command
{
    protected $signature = 'documents:reindex {--all : Re-extract text for every version, not only versions without extracted text}';
    protected $description = 'Re-extract the text of document versions so their content can be viewed in the browser and searched';

    public function handle(): int
    {
        $q = DocumentVersion::query();
        if (! $this->option('all')) $q->where(fn ($w) => $w->whereNull('content_text')->orWhere('content_text', ''));
        $count = 0;
        foreach ($q->orderBy('id')->cursor() as $version) {
            IndexDocumentVersion::dispatch($version->id);
            $count++;
        }
        $this->info("Queued reindexing for {$count} version(s).");
        return self::SUCCESS;
    }
}
