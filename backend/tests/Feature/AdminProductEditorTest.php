<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Product;
use App\Models\StorefrontEntry;
use App\Models\User;
use App\Support\ProductGallery;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProductEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_filament_product_creation_also_creates_a_private_editorial_draft(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'QA Product', 'slug' => 'qa-filament-product', 'price' => 140000,
                'category' => 'seedlings', 'is_active' => true, 'sort_order' => 0,
            ])->call('create')->assertHasNoFormErrors();

        $product = Product::where('slug', 'qa-filament-product')->firstOrFail();
        $entry = StorefrontEntry::where('kind', 'product')->where('slug', 'giong-qa-filament-product')->firstOrFail();
        $this->assertFalse($entry->is_published);
        $this->assertSame($product->name, $entry->title);
    }

    public function test_image_preview_is_private_and_removed_image_is_cleaned_up(): void
    {
        $disk = Storage::fake('public');
        $image = UploadedFile::fake()->image('product.jpg');
        $path = 'products/cover_path/'.Str::uuid().'.jpg';
        $disk->put($path, file_get_contents($image->getRealPath()));
        $product = Product::create([
            'name' => 'QA product', 'slug' => 'qa-photo', 'price' => 100,
            'category' => 'seedlings', 'cover_path' => $path,
        ]);
        $preview = route('admin.products.image', [$product, 'cover_path', basename($path)]);
        $this->get($preview)->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get($preview)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['cover_path' => null])->call('save')->assertHasNoFormErrors();

        $this->assertNull($product->fresh()->cover_path);
        $disk->assertMissing($path);
        $this->get($preview)->assertNotFound();
    }

    public function test_admin_can_edit_the_published_product_intro_and_body(): void
    {
        $this->seed(ProductCatalogSeeder::class);

        $product = Product::query()->where('slug', 'chanh-day-ntt-one')->firstOrFail();
        $this->assertStringStartsWith('Giống chanh dây NTT ONE là dòng giống', $product->editorial_intro);
        $this->assertStringContainsString('<figure>', $product->details_html);
        $original = $this->getJson('/api/san-pham/chanh-day-ntt-one')->assertOk()->json();
        $this->assertSame($product->editorial_intro, $original['editorial_intro']);
        $this->assertStringContainsString('/images/migrated/3a2f101971e6fd8ba661.webp', $original['details_html']);

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm([
                'editorial_intro' => 'Đoạn giới thiệu đã cập nhật.',
                'details_html' => '<h3>Nội dung đã cập nhật</h3><script>alert(1)</script>',
            ])
            ->call('save')->assertHasNoFormErrors();

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertSet('data.details_html', fn (mixed $state): bool => str_contains(
                json_encode($state, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'Nội dung đã cập nhật',
            ));

        $payload = $this->getJson('/api/san-pham/chanh-day-ntt-one')->assertOk()
            ->assertJsonPath('editorial_intro', 'Đoạn giới thiệu đã cập nhật.')
            ->json();
        $this->assertStringContainsString('<h3>Nội dung đã cập nhật</h3>', $payload['details_html']);
        $this->assertStringNotContainsString('<script>', $payload['details_html']);
    }

    public function test_removed_originals_stay_removed_when_reopening_an_empty_gallery(): void
    {
        $product = Product::create([
            'name' => 'NTT ONE', 'slug' => 'chanh-day-ntt-one', 'price' => 100,
            'category' => 'seedlings', 'is_active' => true,
        ]);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['gallery_images' => []])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame([], $product->fresh()->gallery_images);
        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertSet('data.gallery_images', []);
        $this->getJson('/api/san-pham/chanh-day-ntt-one')->assertOk()
            ->assertJsonPath('gallery', []);
    }

    public function test_product_gallery_can_reorder_originals_and_serve_an_uploaded_photo(): void
    {
        Storage::fake('public');
        $product = Product::create([
            'name' => 'NTT ONE', 'slug' => 'chanh-day-ntt-one', 'price' => 100,
            'category' => 'seedlings', 'is_active' => true,
        ]);
        $defaults = ProductGallery::defaults($product);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['gallery_images' => [
                ['source' => 'existing', 'existing' => $defaults[1]['url'], 'alt' => 'Ảnh gốc thứ 2'],
                ['source' => 'upload', 'path' => UploadedFile::fake()->image('product.jpg'), 'alt' => 'Ảnh mới'],
            ]])
            ->call('save')->assertHasNoFormErrors();

        $payload = $this->getJson('/api/san-pham/chanh-day-ntt-one')->assertOk()
            ->assertJsonPath('gallery.0.alt', 'Ảnh mới')
            ->assertJsonPath('gallery.1.url', $defaults[1]['url'])->json();
        $path = $product->fresh()->gallery_images[0]['path'];
        Storage::disk('public')->assertExists($path);
        $this->getJson('/api/san-pham')->assertOk()
            ->assertJsonPath('data.0.gallery_cover_url', $payload['gallery'][0]['url']);
        $this->get($payload['gallery'][0]['url'])->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('admin.products.image', [$product, 'gallery', basename($path)]))->assertOk();
    }

    public function test_replacing_a_gallery_photo_with_a_new_upload_makes_the_new_photo_first(): void
    {
        Storage::fake('public');
        $product = Product::create([
            'name' => 'NTT ONE', 'slug' => 'chanh-day-ntt-one', 'price' => 100,
            'category' => 'seedlings', 'is_active' => true,
        ]);
        $defaults = ProductGallery::defaults($product);
        $gallery = array_map(fn (array $image) => [
            'source' => 'existing', 'existing' => $image['url'], 'alt' => $image['alt'],
        ], $defaults);
        $gallery[2] = [
            'source' => 'upload', 'path' => UploadedFile::fake()->image('replacement.jpg'), 'alt' => 'Ảnh vừa thay',
        ];

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $editor = Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['gallery_images' => $gallery])
            ->call('save')->assertHasNoFormErrors();

        $saved = $product->fresh()->gallery_images;
        $newPath = $saved[0]['path'] ?? null;
        $this->assertIsString($newPath);
        Storage::disk('public')->assertExists($newPath);

        $payload = $this->getJson('/api/san-pham/chanh-day-ntt-one')->assertOk()->json();
        $this->assertSame('Ảnh vừa thay', $payload['gallery'][0]['alt']);
        $this->assertSame($defaults[0]['url'], $payload['gallery'][1]['url']);
        $this->assertSame($defaults[1]['url'], $payload['gallery'][2]['url']);
        $this->assertStringContainsString(basename($newPath), $payload['gallery'][0]['url']);
        $this->get($payload['gallery'][0]['url'])->assertOk()->assertHeader('Content-Type', 'image/webp');
        $preview = route('admin.products.image', [$product, 'gallery', basename($newPath)], absolute: false);
        $this->get(route('admin.products.image', [$product, 'gallery', basename($newPath)]))->assertOk();
        $this->assertSame($newPath, $editor->instance()->getRecord()->gallery_images[0]['path'] ?? null);
        $this->assertSame($newPath, array_values($editor->get('data.gallery_images.0.path'))[0] ?? null);
        $upload = $editor->instance()->getSchemaComponent('form.gallery_images.0.path', withHidden: true);
        $this->assertNotNull($upload);
        $this->assertSame($newPath, array_values($upload->getRawState())[0] ?? null);
        $this->assertSame($preview, array_values($upload->getUploadedFiles())[0]['url'] ?? null);

        $reopened = Livewire::test(EditProduct::class, ['record' => $product->id]);
        $rows = array_values($reopened->get('data.gallery_images'));
        $this->assertSame('upload', $rows[0]['source']);
        $this->assertSame($newPath, array_values($rows[0]['path'])[0]);
        $this->assertNotContains($defaults[2]['url'], array_column($rows, 'existing'));
    }
}
