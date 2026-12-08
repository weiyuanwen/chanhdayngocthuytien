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

        $payload = $this->getJson('/api/san-pham/chanh-day-ntt-one')->assertOk()
            ->assertJsonPath('editorial_intro', 'Đoạn giới thiệu đã cập nhật.')
            ->json();
        $this->assertStringContainsString('<h3>Nội dung đã cập nhật</h3>', $payload['details_html']);
        $this->assertStringNotContainsString('<script>', $payload['details_html']);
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
            ->assertJsonPath('gallery.0.url', $defaults[1]['url'])
            ->assertJsonPath('gallery.1.alt', 'Ảnh mới')->json();
        $path = $product->fresh()->gallery_images[1]['path'];
        Storage::disk('public')->assertExists($path);
        $this->get($payload['gallery'][1]['url'])->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('admin.products.image', [$product, 'gallery', basename($path)]))->assertOk();
    }
}
