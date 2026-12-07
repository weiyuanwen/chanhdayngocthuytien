<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\StorefrontEntry;
use App\Models\User;
use Filament\Facades\Filament;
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
        $user=User::factory()->create();
        $user->forceFill(['is_admin'=>true])->save();
        $this->actingAs($user);

        Livewire::test(\App\Filament\Resources\Products\Pages\CreateProduct::class)
            ->fillForm([
                'name'=>'QA Product','slug'=>'qa-filament-product','price'=>140000,
                'category'=>'seedlings','is_active'=>true,'sort_order'=>0,
            ])->call('create')->assertHasNoFormErrors();

        $product=Product::where('slug','qa-filament-product')->firstOrFail();
        $entry=StorefrontEntry::where('kind','product')->where('slug','giong-qa-filament-product')->firstOrFail();
        $this->assertFalse($entry->is_published);
        $this->assertSame($product->name,$entry->title);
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
}
