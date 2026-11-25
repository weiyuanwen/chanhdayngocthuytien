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
    public function test_invalid_request_is_rejected(): void {
        $this->postJson('/api/consultations',['phone'=>'123','topic'=>'bad'])->assertUnprocessable()->assertJsonValidationErrors(['customer_name','phone','topic','message']);
        $this->assertDatabaseCount('consultation_requests',0);
    }
}
