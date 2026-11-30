<?php

namespace Tests\Feature;

use App\Filament\Resources\MediaAssets\Pages\CreateMediaAsset;
use App\Models\Article;
use App\Models\MediaAsset;
use App\Models\User;
use App\Support\MediaLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    private function validImage(): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLytQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent('fruit.png', $png);
    }

    public function test_upload_requires_editor_and_reuses_identical_files(): void
    {
        Storage::fake('public');
        $picture = $this->validImage();
        $this->post('/admin/media-api', ['image' => $picture])->assertForbidden();
        $sales = User::factory()->create(['email' => 'sales@chanhdayngocthuytien.vn']);
        $sales->forceFill(['admin_role' => 'sales'])->save();
        $this->actingAs($sales)->post('/admin/media-api', ['image' => $this->validImage()])->assertForbidden();
        $editor = User::factory()->create(['email' => 'editor@chanhdayngocthuytien.vn']);
        $editor->forceFill(['admin_role' => 'editor'])->save();
        $this->actingAs($editor);
        $res = $this->postJson('/admin/media-api', ['image' => $this->validImage()])->assertCreated();
        $this->assertStringStartsWith('/storage/editorial/', $res->json('url'));
        $this->assertDatabaseCount('media_assets', 1);
        $path = MediaAsset::firstOrFail()->path;
        Storage::disk('public')->assertExists($path);
        $this->postJson('/admin/media-api', ['image' => $this->validImage()])->assertCreated();
        $this->assertDatabaseCount('media_assets', 1);
        $this->patchJson('/admin/media-api/'.MediaAsset::first()->id, ['alt_text' => 'Vườn chanh dây'])->assertOk();
        $this->getJson('/admin/media-api')->assertOk()->assertJsonCount(1, 'data');
        $id = MediaAsset::firstOrFail()->id;
        $this->deleteJson('/admin/media-api/'.$id)->assertOk()->assertJsonPath('archived', true);
        $this->assertNotNull(MediaAsset::findOrFail($id)->archived_at);
        Storage::disk('public')->assertExists($path);
        $this->patchJson('/admin/media-api/'.$id.'/restore')->assertOk()->assertJsonPath('archived', false);
        $this->assertNull(MediaAsset::findOrFail($id)->archived_at);
    }

    public function test_filament_media_resource_accepts_image_and_creates_a_public_record(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        Livewire::test(CreateMediaAsset::class)
            ->fillForm(['upload' => $this->validImage(), 'alt_text' => 'Giống chanh dây'])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseCount('media_assets', 1);
        $this->assertSame('Giống chanh dây', MediaAsset::firstOrFail()->alt_text);
        Storage::disk('public')->assertExists(MediaAsset::firstOrFail()->path);
    }

    public function test_export_packages_public_media_into_hashed_frontend_paths(): void
    {
        Storage::fake('public');
        $asset = MediaLibrary::register($this->validImage());
        $post = ['kind' => 'post', 'id' => 10, 'slug' => 'media-test', 'url' => '', 'title' => 'Media test',
            'summary' => '', 'html' => '<p>Old</p>', 'image' => '', 'date' => '2026-01-01T00:00:00',
            'modified' => '2026-01-01T00:00:00', 'categories' => [], 'gallery' => [], 'extraImages' => [], 'videos' => []];
        $input = tempnam(sys_get_temp_dir(), 'ntt-media-');
        $output = $input.'.json';
        file_put_contents($input, json_encode(['records' => [$post], 'categories' => [], 'videos' => []]));
        Article::create(['title' => 'Media test', 'slug' => 'media-test',
            'is_published' => true, 'body' => '<p><img src="'.$asset->public_url.'" alt="Fruit"></p>',
            'image_url' => $asset->public_url]);
        try {
            $this->artisan('content:export-storefront', ['snapshot' => $input, 'output' => $output])->assertSuccessful();
            $data = json_decode(file_get_contents($output), true);
            $this->assertCount(1, $data['media']);
            $this->assertSame($asset->sha256, $data['media'][0]['sha256']);
            $this->assertSame('/images/'.$asset->path, $data['media'][0]['source']);
            $mediaPost = collect($data['records'])->firstWhere('slug', 'media-test');
            $this->assertSame('/images/'.$asset->path, $mediaPost['image']);
            $this->assertStringContainsString('/images/'.$asset->path, $mediaPost['html']);
        } finally {
            @unlink($input);
            @unlink($output);
        }
    }

    public function test_duplicate_upload_restores_missing_file_and_rejects_corruption(): void
    {
        Storage::fake('public');
        $asset = MediaLibrary::register($this->validImage());
        $disk = Storage::disk('public');
        $disk->delete($asset->path);
        $this->assertSame($asset->id, MediaLibrary::register($this->validImage())->id);
        $disk->assertExists($asset->path);

        $bytes = $disk->get($asset->path);
        $disk->delete($asset->path);
        $disk->put('editorial/incoming/fruit.png', $bytes);
        $this->assertSame($asset->id, MediaLibrary::registerStored('editorial/incoming/fruit.png')->id);
        $disk->assertExists($asset->path);
        $this->assertSame($asset->sha256, hash_file('sha256', $disk->path($asset->path)));

        $disk->put($asset->path, 'corrupt bytes');
        $this->expectException(\RuntimeException::class);
        MediaLibrary::register($this->validImage());
    }

    public function test_svg_and_invalid_files_are_rejected(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $this->postJson('/admin/media-api', ['image' => UploadedFile::fake()->create('evil.svg', 4, 'image/svg+xml')])
            ->assertUnprocessable();
        $this->assertDatabaseCount('media_assets',0);
    }
}
