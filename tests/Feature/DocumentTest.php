<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        Storage::fake('local');
    }

    private function upload($user, string $access = 'public'): Document
    {
        $this->actingAs($user)->post('/documents', [
            'title' => 'اتفاقية التوريد', 'access' => $access, 'file' => UploadedFile::fake()->create('contract.txt', 5, 'text/plain'),
        ])->assertRedirect();

        return Document::firstOrFail();
    }

    public function test_upload_creates_first_version_and_stores_the_file(): void
    {
        $sec = $this->makeUser('secretary');
        $doc = $this->upload($sec);

        $this->assertSame($this->deptA->id, $doc->department_id);
        $this->assertSame(1, $doc->versions()->count());
        Storage::disk('local')->assertExists($doc->versions()->first()->path);
    }

    public function test_new_upload_adds_a_new_version(): void
    {
        $sec = $this->makeUser('secretary');
        $doc = $this->upload($sec);

        $this->actingAs($sec)->post(route('documents.versions.store', $doc), [
            'file' => UploadedFile::fake()->create('contract-v2.txt', 6, 'text/plain'), 'note' => 'تعديل البنود',
        ])->assertRedirect();

        $this->assertSame([2, 1], $doc->versions()->pluck('version')->all());
        $this->actingAs($sec)->get(route('documents.download', [$doc, $doc->versions()->first()]))->assertOk();
    }

    public function test_private_document_is_forbidden_for_others(): void
    {
        $owner = $this->makeUser('employee');
        $other = $this->makeUser('employee');
        $doc = $this->upload($owner, 'private');

        $this->actingAs($other)->get(route('documents.show', $doc))->assertForbidden();
        $this->actingAs($other)->get(route('documents.download', [$doc, $doc->versions()->first()]))->assertForbidden();
        $this->actingAs($owner)->get(route('documents.show', $doc))->assertOk();
    }

    public function test_restricted_document_is_visible_to_secretary_only(): void
    {
        $owner = $this->makeUser('manager');
        $sec = $this->makeUser('secretary');
        $emp = $this->makeUser('employee');
        $doc = $this->upload($owner, 'restricted');

        $this->actingAs($sec)->get(route('documents.show', $doc))->assertOk();
        $this->actingAs($emp)->get(route('documents.show', $doc))->assertForbidden();
    }

    public function test_search_finds_documents_by_extracted_text(): void
    {
        $sec = $this->makeUser('secretary');
        $doc = $this->upload($sec);
        $doc->versions()->first()->update(['content_text' => 'بند التسليم خلال ثلاثين يوما']);

        $this->actingAs($sec)->get('/documents?q='.urlencode('التسليم'))->assertSee('اتفاقية التوريد');
        $this->actingAs($sec)->get('/documents?q=zzzzzz')->assertDontSee('اتفاقية التوريد');
    }
}
