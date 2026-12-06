<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CurrentAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_two_tier_data_can_be_imported_and_queried_without_touching_legacy(): void
    {
        DB::table('provinces')->insert(['code' => '99', 'label' => 'Legacy Province']);
        $this->artisan('addresses:import-current')->assertSuccessful();
        $this->assertDatabaseCount('current_provinces', 0);
        $this->artisan('addresses:import-current', ['--apply' => true])->assertSuccessful();
        $this->assertDatabaseCount('current_provinces', 34);
        $this->assertDatabaseCount('current_wards', 3321);
        $this->assertDatabaseHas('provinces', ['code' => '99', 'label' => 'Legacy Province']);
        $list = $this->getJson('/api/dia-chi/hien-hanh/tinh-thanh')->assertOk()->json();
        $this->assertCount(34, $list);
        $this->assertTrue(collect($list)->contains('code', '52'));
        $wards = $this->getJson('/api/dia-chi/hien-hanh/tinh-thanh/52/xa-phuong')->assertOk()->json();
        $this->assertCount(135, $wards);
        $this->assertTrue(collect($wards)->contains('label', 'Xã Chư Sê'));
        $this->getJson('/api/dia-chi/hien-hanh/tinh-thanh/abc/xa-phuong')->assertNotFound();
        $this->artisan('addresses:import-current', ['--apply' => true])->assertSuccessful();
        $this->assertDatabaseCount('current_wards', 3321);
    }

    public function test_invalid_address_snapshot_is_not_imported(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ntt-address-');
        try {
            file_put_contents($file, json_encode(['license'=>'CC BY 4.0','provinces'=>[], 'wards'=>[]]));
            $this->artisan('addresses:import-current', ['file' => $file, '--apply' => true])->assertFailed();
            $this->assertDatabaseCount('current_provinces', 0);
        } finally {
            @unlink($file);
        }
    }
}
