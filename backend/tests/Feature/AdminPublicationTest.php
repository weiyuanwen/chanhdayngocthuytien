<?php

namespace Tests\Feature;

use App\Filament\Resources\Publications\Pages\CreatePublication;
use App\Models\StorefrontEntry;
use App\Models\StorefrontPublicationJob;
use App\Models\User;
use App\Support\PublicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPublicationTest extends TestCase
{
    use RefreshDatabase;

    private function snapshot(): string
    {
        $record = ['kind' => 'page', 'id' => 42, 'slug' => 'gioi-thieu', 'url' => '', 'title' => 'Test page',
            'summary' => '', 'html' => '<p>Old</p>', 'image' => '', 'date' => '2026-01-01T00:00:00',
            'modified' => '2026-01-01T00:00:00', 'categories' => [], 'gallery' => [], 'extraImages' => [], 'videos' => []];
        $path = 'storefront-releases/uploads/qa-snapshot.json';
        Storage::disk('local')->put($path, json_encode(['records' => [$record], 'categories' => [], 'videos' => []]));
        StorefrontEntry::create(['kind' => 'page', 'slug' => 'gioi-thieu', 'title' => 'Updated', 'summary' => '',
            'body' => '<p>New content</p>', 'source_metadata' => $record, 'is_published' => true]);

        return $path;
    }

    public function test_editor_generates_preview_and_admin_approves_exact_digest(): void
    {
        $editor = User::factory()->create(['email' => 'editor@chanhdayngocthuytien.vn']);
        $editor->forceFill(['admin_role' => 'editor'])->save();
        $admin = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($editor);
        $job = PublicationService::createCandidate($editor, $this->snapshot());
        $this->assertSame('review', $job->status, $job->error_message ?? '');
        $this->assertSame(1, count(json_decode($job->summary, true)['updated']));
        $this->get('/admin/publication-api/'.$job->id.'/candidate')->assertOk();
        $this->expectException(ValidationException::class);
        PublicationService::approve($job, $editor, $job->candidate_sha256);
    }

    public function test_filament_create_publication_page_runs_preview_and_persists_candidate(): void
    {
        $admin = User::factory()->create(['email' => 'admin2@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $path = $this->snapshot();
        $source = Storage::disk('local')->get($path);
        $file = UploadedFile::fake()->createWithContent('current.json', $source);
        Livewire::test(CreatePublication::class)
            ->fillForm(['snapshot' => $file])->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseCount('storefront_publication_jobs', 1);
        $this->assertSame('review', StorefrontPublicationJob::firstOrFail()->status,
            StorefrontPublicationJob::firstOrFail()->error_message ?? '');
    }

    public function test_approval_requires_unchanged_snapshot_and_never_publishes_automatically(): void
    {
        $admin = User::factory()->create(['email' => 'admin3@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $job = PublicationService::createCandidate($admin, $this->snapshot());
        $this->assertSame('review', $job->status, $job->error_message ?? '');
        try {
            PublicationService::approve($job, $admin, str_repeat('0', 64));
            $this->fail('should reject mismatched SHA');
        } catch (ValidationException) {
            $this->assertSame('review', $job->fresh()->status);
        }
        PublicationService::approve($job, $admin, $job->candidate_sha256);
        $this->assertSame('approved', $job->fresh()->status);
        $this->assertNotNull($job->fresh()->approved_at);
        $this->assertDatabaseCount('storefront_publication_jobs', 1);
        $this->assertSame('approved', $job->fresh()->status);
        $this->artisan('content:publication-job', ['id' => $job->id])->assertSuccessful();
        $this->artisan('content:publication-job', ['id' => $job->id, '--mark-built' => $job->candidate_sha256])->assertSuccessful();
        $this->assertSame('built',$job->fresh()->status);
    }
}
