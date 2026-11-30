<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StorefrontEntry;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
