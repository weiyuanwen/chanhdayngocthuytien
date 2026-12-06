<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LocalizedRoutesTest extends TestCase
{
    public function test_admin_and_public_api_routes_use_vietnamese_paths(): void
    {
        $this->assertSame('quan-tri/dang-nhap', Route::getRoutes()->getByName('filament.admin.auth.login')->uri());
        $this->assertSame('quan-tri/don-hang', Route::getRoutes()->getByName('filament.admin.resources.don-hang.index')->uri());
        $this->assertSame('api/don-hang', Route::getRoutes()->getByName('api.don-hang')->uri());
        $this->assertSame('api/yeu-cau-tu-van', Route::getRoutes()->getByName('api.yeu-cau-tu-van')->uri());
        $this->assertSame('api/san-pham', Route::getRoutes()->getByName('api.san-pham')->uri());
    }

    public function test_old_admin_paths_redirect_to_the_vietnamese_panel_paths(): void
    {
        $this->get('/admin/orders')->assertStatus(301)->assertRedirect('/quan-tri/don-hang');
        $this->get('/admin/login')->assertStatus(301)->assertRedirect('/quan-tri/dang-nhap');
    }
}
