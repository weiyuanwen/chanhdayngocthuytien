<?php

namespace Tests\Feature;

use App\Filament\Resources\Consultations\Pages\ListConsultations;
use App\Models\ConsultationRequest;
use App\Models\User;
use App\Models\WebsiteNotification;
use App\Support\ConsultationDeletion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConsultationDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_unlocks_bulk_soft_deletion_for_authorized_staff(): void
    {
        $user = User::factory()->create(['admin_role' => 'support']);
        $this->actingAs($user);
        $first = ConsultationRequest::create(['customer_name' => 'A', 'phone' => '0900000001', 'topic' => 'seedling', 'message' => 'A']);
        $second = ConsultationRequest::create(['customer_name' => 'B', 'phone' => '0900000002', 'topic' => 'seedling', 'message' => 'B']);
        $page = Livewire::test(ListConsultations::class)
            ->assertTableBulkActionHidden('hideSelected')
            ->set('tableSearch', 'wrong-code');
        $this->assertFalse(ConsultationDeletion::allowed());
        $page->set('tableSearch', '25251325')->assertSet('tableSearch', '')
            ->assertTableBulkActionVisible('hideSelected')
            ->callTableBulkAction('hideSelected', [$first, $second]);
        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);
        $this->assertSame(0, ConsultationRequest::count());
    }

    public function test_unlock_requires_permission_and_expires(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'editor']));
        $this->assertFalse(ConsultationDeletion::unlock('25251325'));
        $this->actingAs(User::factory()->create(['admin_role' => 'support']));
        $this->assertTrue(ConsultationDeletion::unlock('25251325'));
        $this->travel(16)->minutes();
        $this->assertFalse(ConsultationDeletion::allowed());
    }

    public function test_deleted_newsletter_is_not_recreated_on_repeat_submission(): void
    {
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '0900000001'])->assertOk();
        ConsultationRequest::firstOrFail()->delete();
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '0900000001'])->assertOk();
        $this->assertSame(1, ConsultationRequest::withTrashed()->count());
        $this->assertSame(0, ConsultationRequest::count());
    }
    public function test_hiding_a_request_cancels_its_unsent_notification(): void
    {
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000001', 'topic' => 'seedling', 'message' => 'Test']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);
        $request->delete();
        $this->assertNotNull($notification->fresh()->cancelled_at);
        $this->assertNull($notification->fresh()->delivered_at);
    }

}
