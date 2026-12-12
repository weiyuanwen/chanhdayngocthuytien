<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\MediaAssets\Pages\CreateMediaAsset;
use App\Models\Article;
use App\Models\MediaAsset;
use App\Models\User;
use App\Support\MediaLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminMediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_cover_upload_is_converted_to_webp_before_being_registered(): void
    {
        Storage::fake('public');

        $asset = MediaLibrary::registerWebp(UploadedFile::fake()->image('cover.png', 32, 24), destination: 'public');

        $this->assertSame('image/webp', $asset->mime_type);
        $this->assertStringEndsWith('.webp', $asset->path);
        $this->assertSame('image/webp', getimagesize(Storage::disk('public')->path($asset->path))['mime']);
    }

    public function test_cover_upload_does_not_fall_back_to_local_storage_when_r2_is_unconfigured(): void
    {
        Storage::fake('public');

        try {
            MediaLibrary::registerWebp(UploadedFile::fake()->image('cover.png', 32, 24));
            $this->fail('The cover upload must require a working R2 configuration.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Không tải được ảnh lên Cloudflare R2. Hãy kiểm tra cấu hình trong Cài đặt.',
                $exception->errors()['upload'][0],
            );
        }

        $this->assertDatabaseCount('media_assets', 0);
    }

    private function validImage(): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLytQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent('fruit.png', $png);
    }

    public function test_upload_requires_editor_and_reuses_identical_files(): void
    {
        Storage::fake('public');
        $picture = $this->validImage();
        $this->post('/quan-tri/thu-vien-anh-api', ['image' => $picture])->assertForbidden();
        $sales = User::factory()->create(['email' => 'sales@chanhdayngocthuytien.vn']);
        $sales->forceFill(['admin_role' => 'sales'])->save();
        $this->actingAs($sales)->post('/quan-tri/thu-vien-anh-api', ['image' => $this->validImage()])->assertForbidden();
        $editor = User::factory()->create(['email' => 'editor@chanhdayngocthuytien.vn']);
        $editor->forceFill(['admin_role' => 'editor'])->save();
        $this->actingAs($editor);
        $res = $this->postJson('/quan-tri/thu-vien-anh-api', ['image' => $this->validImage()])->assertCreated();
        $this->assertMatchesRegularExpression('~^/storage/editorial/[a-f0-9]{2}/[a-f0-9]{12}\.png$~D', $res->json('url'));
        $this->assertDatabaseCount('media_assets', 1);
        $path = MediaAsset::firstOrFail()->path;
        Storage::disk('public')->assertExists($path);
        $this->postJson('/quan-tri/thu-vien-anh-api', ['image' => $this->validImage()])->assertCreated();
        $this->assertDatabaseCount('media_assets', 1);
        $this->patchJson('/quan-tri/thu-vien-anh-api/'.MediaAsset::first()->id, ['alt_text' => 'Vườn chanh dây'])->assertOk();
        $this->getJson('/quan-tri/thu-vien-anh-api')->assertOk()->assertJsonCount(1, 'data');
        $id = MediaAsset::firstOrFail()->id;
        $this->deleteJson('/quan-tri/thu-vien-anh-api/'.$id)->assertOk()->assertJsonPath('archived', true);
        $this->assertNotNull(MediaAsset::findOrFail($id)->archived_at);
        Storage::disk('public')->assertExists($path);
        $this->patchJson('/quan-tri/thu-vien-anh-api/'.$id.'/restore')->assertOk()->assertJsonPath('archived', false);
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

    public function test_media_library_renders_a_preview_and_copyable_public_path(): void
    {
        Storage::fake('public');
        $asset = MediaLibrary::register($this->validImage());
        $asset->update(['alt_text' => 'Ảnh quả chanh dây']);
        $this->actingAs(User::factory()->create([
            'email' => 'editor@chanhdayngocthuytien.vn',
            'admin_role' => 'editor',
        ]));

        $this->get('/quan-tri/thu-vien-anh')
            ->assertOk()
            ->assertSeeHtml('src="'.url('/quan-tri/thu-vien-anh-api/'.$asset->id.'/preview/small').'"')
            ->assertSeeHtml('alt="Ảnh quả chanh dây"')
            ->assertSeeText('Dung lượng gốc')
            ->assertSeeText('523321.png')
            ->assertSeeHtml('value="'.route('api.anh-bai-viet', ['path' => $asset->path]).'"')
            ->assertSeeHtml('data-copy-url')
            ->assertSee('filament-media-copy-', false)
            ->assertSeeText('Bấm vào đường dẫn để sao chép.')
            ->assertDontSeeText('Sao chép liên kết');

        $this->get('/quan-tri/thu-vien-anh/'.$asset->id.'/edit')
            ->assertOk()
            ->assertSeeHtml('src="'.url('/quan-tri/thu-vien-anh-api/'.$asset->id.'/preview/large').'"')
            ->assertSeeHtml('value="'.route('api.anh-bai-viet', ['path' => $asset->path]).'"')
            ->assertSeeHtml('data-copy-url')
            ->assertDontSeeText('Sao chép liên kết');
    }

    public function test_media_preview_serves_smaller_webp_and_keeps_the_original(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $canvas = imagecreatetruecolor(1200, 800);
        imagefilledrectangle($canvas, 0, 0, 1199, 799, imagecolorallocate($canvas, 20, 105, 40));
        ob_start();
        imagepng($canvas);
        $png = ob_get_clean();
        $asset = MediaLibrary::register(UploadedFile::fake()->createWithContent('garden.png', $png));
        $url = '/quan-tri/thu-vien-anh-api/'.$asset->id.'/preview/small';

        $this->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create([
            'email' => 'editor@chanhdayngocthuytien.vn',
            'admin_role' => 'editor',
        ]));

        $preview = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertTrue($preview->headers->hasCacheControlDirective('private'));
        $file = $preview->baseResponse->getFile()->getPathname();
        $dimensions = getimagesize($file);
        $this->assertSame(256, $dimensions[0]);
        $this->assertLessThan(strlen($png), filesize($file));
        $this->assertSame($png, Storage::disk('public')->get($asset->path));
        $this->assertSame($file, $this->get($url)->assertOk()->baseResponse->getFile()->getPathname());
    }

    public function test_editor_can_select_a_cover_and_preview_its_library_url_before_saving(): void
    {
        Storage::fake('public');
        $asset = MediaLibrary::register($this->validImage());
        $asset->update(['alt_text' => 'Vườn chanh dây']);
        $this->actingAs(User::factory()->create([
            'email' => 'editor@chanhdayngocthuytien.vn',
            'admin_role' => 'editor',
        ]));

        Livewire::test(CreateArticle::class)
            ->set('data.title', 'Bài có ảnh bìa')
            ->set('data.image_url', $asset->public_url)
            ->assertSeeHtml('src="'.$asset->public_url.'"')
            ->assertSee('Đường dẫn ảnh bìa')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('articles', ['slug' => 'bai-co-anh-bia', 'image_url' => $asset->public_url]);
    }

    public function test_editor_cannot_select_archived_media_and_can_keep_an_existing_cover(): void
    {
        Storage::fake('public');
        $asset = MediaLibrary::register($this->validImage());
        $asset->update(['archived_at' => now()]);
        $this->actingAs(User::factory()->create([
            'email' => 'editor@chanhdayngocthuytien.vn',
            'admin_role' => 'editor',
        ]));
        $article = Article::create([
            'title' => 'Bài đã có ảnh',
            'slug' => 'bai-da-co-anh',
            'image_url' => '/images/articles/anh-cu.webp',
        ]);

        Livewire::test(EditArticle::class, ['record' => $article->id])
            ->assertSee('/images/articles/anh-cu.webp')
            ->call('save')->assertHasNoFormErrors()
            ->set('data.image_url', $asset->public_url)
            ->call('save')->assertHasFormErrors(['image_url']);

        $this->assertSame('/images/articles/anh-cu.webp', $article->fresh()->image_url);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_export_packages_new_and_legacy_editorial_media(bool $useLegacyPath): void
    {
        Storage::fake('public');
        $asset = MediaLibrary::register($this->validImage());
        $articleImagePath = $asset->path;
        if ($useLegacyPath) {
            $articleImagePath = 'editorial/'.substr($asset->sha256, 0, 2).'/'.$asset->sha256.'.png';
            Storage::disk('public')->copy($asset->path, $articleImagePath);
        }
        $articleImageUrl = '/storage/'.$articleImagePath;
        $post = ['kind' => 'post', 'id' => 10, 'slug' => 'media-test', 'url' => '', 'title' => 'Media test',
            'summary' => '', 'html' => '<p>Old</p>', 'image' => '', 'date' => '2026-01-01T00:00:00',
            'modified' => '2026-01-01T00:00:00', 'categories' => [], 'gallery' => [], 'extraImages' => [], 'videos' => []];
        $input = tempnam(sys_get_temp_dir(), 'ntt-media-');
        $output = $input.'.json';
        file_put_contents($input, json_encode(['records' => [$post], 'categories' => [], 'videos' => []]));
        Article::create(['title' => 'Media test', 'slug' => 'media-test',
            'is_published' => true, 'body' => '<p><img src="'.$articleImageUrl.'" alt="Fruit"></p>',
            'image_url' => $articleImageUrl]);
        try {
            $this->artisan('content:export-storefront', ['snapshot' => $input, 'output' => $output])->assertSuccessful();
            $data = json_decode(file_get_contents($output), true);
            $this->assertCount(1, $data['media']);
            $this->assertSame($asset->sha256, $data['media'][0]['sha256']);
            $this->assertSame('/images/'.$articleImagePath, $data['media'][0]['source']);
            $mediaPost = collect($data['records'])->firstWhere('slug', 'media-test');
            $this->assertSame('/images/'.$articleImagePath, $mediaPost['image']);
            $this->assertStringContainsString('/images/'.$articleImagePath, $mediaPost['html']);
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
        $this->postJson('/quan-tri/thu-vien-anh-api', ['image' => UploadedFile::fake()->create('evil.svg', 4, 'image/svg+xml')])
            ->assertUnprocessable();
        $this->assertDatabaseCount('media_assets',0);
    }
}
