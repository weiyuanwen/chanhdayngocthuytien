<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ConsultationSubmissionTest extends TestCase {
    use RefreshDatabase;
    public function test_valid_request_is_persisted(): void {
        $this->postJson('/api/consultations',['customer_name'=>'Test customer','phone'=>'0900000000','topic'=>'technical','message'=>'Testing in isolated database'])->assertCreated()->assertJsonStructure(['request_number']);
        $this->assertDatabaseHas('consultation_requests',['customer_name'=>'Test customer','status'=>'new','topic'=>'technical']);
    }
    public function test_retry_replays_receipt_and_rejects_changed_payload(): void {
        $payload = ['request_id'=>'b6be2d50-b5f3-4bb0-a6e8-8b25050a2e80','customer_name'=>'QA','phone'=>'0900000000','topic'=>'technical','message'=>'Synthetic QA'];
        $first = $this->postJson('/api/consultations', $payload)->assertCreated();
        $this->postJson('/api/consultations', [...$payload, 'email'=>null, 'status'=>'closed'])->assertOk()
            ->assertJsonPath('request_number', $first->json('request_number'));
        $this->postJson('/api/consultations', [...$payload, 'message'=>'Changed'])->assertConflict();
        $this->assertDatabaseCount('consultation_requests', 1);
        $this->assertDatabaseHas('consultation_requests', ['status'=>'new','message'=>'Synthetic QA']);
        $this->assertArrayNotHasKey('request_hash', $first->json());
    }
    public function test_invalid_key_does_not_consume_a_request(): void {
        $payload = ['request_id'=>'b6be2d50-b5f3-4bb0-a6e8-8b25050a2e80','customer_name'=>'QA','phone'=>'0900000000','topic'=>'technical','message'=>'Synthetic QA'];
        $this->postJson('/api/consultations', [...$payload, 'phone'=>'.........'])->assertUnprocessable();
        $this->postJson('/api/consultations', [...$payload, 'request_id'=>'bad'])->assertUnprocessable();
        $this->assertDatabaseCount('consultation_requests', 0);
        $this->postJson('/api/consultations', $payload)->assertCreated();
    }
    public function test_invalid_request_is_rejected(): void {
        $this->postJson('/api/consultations',['phone'=>'123','topic'=>'bad'])->assertUnprocessable()->assertJsonValidationErrors(['customer_name','phone','topic','message']);
        $this->assertDatabaseCount('consultation_requests',0);
    }
}
