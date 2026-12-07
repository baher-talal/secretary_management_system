<?php

namespace App\Http\Controllers;

use App\Jobs\IndexDocumentVersion;
use App\Models\{Department, Document, DocumentCategory, DocumentVersion};
use App\Services\FileStore;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    private const VERSION_COLUMNS = ['id', 'document_id', 'version', 'path', 'original_name', 'size', 'mime', 'note', 'uploaded_by', 'created_at'];

    public function index(Request $r)
    {
        $q = Document::visibleTo($r->user())->with(['category', 'owner'])->withMax('versions', 'version');

        // search in title, description, file names and the text extracted from the files
        if ($s = trim((string) $r->query('q'))) {
            $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('description', 'like', "%$s%")
                ->orWhereHas('versions', fn ($v) => $v->where('original_name', 'like', "%$s%")->orWhere('content_text', 'like', "%$s%")));
        }
        if ($r->filled('category')) $q->where('category_id', $r->query('category'));

        return view('documents.index', [
            'docs' => $q->latest()->paginate(15)->withQueryString(),
            'categories' => DocumentCategory::orderBy('name')->get(),
        ]);
    }

    public function create(Request $r)
    {
        return view('documents.create', [
            'categories' => DocumentCategory::orderBy('name')->get(),
            'departments' => $r->user()->isAdmin() ? Department::orderBy('name')->get() : collect(),
        ]);
    }

    public function store(Request $r)
    {
        $u = $r->user();
        $d = $r->validate([
            'title' => 'required|string|max:255', 'description' => 'nullable|string',
            'category_id' => 'nullable|exists:document_categories,id',
            'access' => 'required|in:public,restricted,private', 'file' => 'required|file|max:20480',
            'department_id' => $u->isAdmin() ? 'required|exists:departments,id' : 'nullable',
        ]);

        $doc = Document::create(['title' => $d['title'], 'description' => $d['description'] ?? null,
            'category_id' => $d['category_id'] ?? null, 'access' => $d['access'], 'owner_id' => $u->id,
            'department_id' => $u->isAdmin() ? $d['department_id'] : $u->department_id]);
        $this->addVersion($doc, $r, 'النسخة الأولى');

        return redirect()->route('documents.show', $doc)->with('ok', 'تم رفع المستند');
    }

    public function show(Request $r, Document $document)
    {
        abort_unless($document->canView($r->user()), 403);

        $versions = $document->versions()->select(self::VERSION_COLUMNS)->with('uploader')->get();
        $current = $versions->firstWhere('id', $r->integer('v')) ?? $versions->first();

        return view('documents.show', ['doc' => $document->load(['category', 'owner']), 'versions' => $versions, 'current' => $current]);
    }

    public function edit(Request $r, Document $document)
    {
        abort_unless($r->user()->isAdmin() || $document->owner_id === $r->user()->id, 403);
        return view('documents.edit', ['doc' => $document->load(['category']), 'categories' => DocumentCategory::orderBy('name')->get()]);
    }

    public function update(Request $r, Document $document)
    {
        abort_unless($r->user()->isAdmin() || $document->owner_id === $r->user()->id, 403);
        $d = $r->validate([
            'title' => 'required|string|max:255', 'description' => 'nullable|string',
            'category_id' => 'nullable|exists:document_categories,id',
            'access' => 'required|in:public,restricted,private',
        ]);
        $document->update($d);
        return redirect()->route('documents.show', $document)->with('ok', 'تم تحديث المستند');
    }

    public function newVersion(Request $r, Document $document)
    {
        abort_unless($document->canView($r->user()), 403);
        $r->validate(['file' => 'required|file|max:20480', 'note' => 'nullable|string|max:255']);
        $this->addVersion($document, $r, $r->input('note'));
        return back()->with('ok', 'تمت إضافة نسخة جديدة');
    }

    public function download(Request $r, Document $document, DocumentVersion $version)
    {
        abort_unless($document->canView($r->user()) && $version->document_id === $document->id, 403);
        return FileStore::download($version);
    }

    /** Inline file stream for the in-browser document viewer (PDF, images, Office and text files). */
    public function preview(Request $r, Document $document, DocumentVersion $version)
    {
        abort_unless($document->canView($r->user()) && $version->document_id === $document->id, 403);
        $ext = strtolower(pathinfo($version->original_name, PATHINFO_EXTENSION));
        $viewable = $version->mime === 'application/pdf'
            || str_starts_with((string) $version->mime, 'image/')
            || in_array($ext, ['xlsx', 'xls', 'docx', 'csv', 'txt', 'md', 'json', 'log', 'xml', 'html', 'htm']);
        abort_unless($viewable, 404);
        return FileStore::inline($version);
    }

    public function destroy(Request $r, Document $document)
    {
        abort_unless($r->user()->isAdmin() || $document->owner_id === $r->user()->id, 403);
        $document->delete();
        return redirect()->route('documents.index')->with('ok', 'تم حذف المستند');
    }

    private function addVersion(Document $doc, Request $r, ?string $note): void
    {
        $version = $doc->versions()->create(FileStore::put($r->file('file')) + [
            'version' => ($doc->versions()->max('version') ?? 0) + 1,
            'note' => $note, 'uploaded_by' => $r->user()->id,
        ]);
        $doc->touch();
        IndexDocumentVersion::dispatchAfterResponse($version->id);
    }
}
