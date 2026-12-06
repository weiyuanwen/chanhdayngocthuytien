<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_are_limited_per_ip_and_return_retry_after(): void
    {
        $payload = ['customer_name'=>'QA','phone'=>'0900000000','address'=>'Test only','items'=>[['product_slug'=>'does-not-exist','quantity'=>1]]];
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.10'])->postJson('/api/don-hang',$payload)->assertUnprocessable();
        }
        $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.10'])
            ->postJson('/api/don-hang',$payload)->assertStatus(429)->assertHeader('Retry-After');
        $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.11'])
            ->postJson('/api/don-hang',$payload)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_consultations_have_an_independent_ip_limit(): void
    {
        $payload = ['customer_name'=>'QA','phone'=>'0900000000','topic'=>'other','message'=>'Request QA'];
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR'=>'198.51.100.1'])->postJson('/api/yeu-cau-tu-van',$payload)->assertCreated();
        }
        $this->withServerVariables(['REMOTE_ADDR'=>'198.51.100.1'])
            ->postJson('/api/yeu-cau-tu-van',$payload)->assertStatus(429);
        $this->withServerVariables(['REMOTE_ADDR'=>'198.51.100.2'])
            ->postJson('/api/yeu-cau-tu-van',$payload)->assertCreated();
    }

    public function test_distributed_ips_cannot_bypass_the_global_checkout_ceiling(): void
    {
        $payload = ['customer_name'=>'QA','phone'=>'0900000000','address'=>'Test only','items'=>[['product_slug'=>'unknown','quantity'=>1]]];
        for ($i=0; $i<120; $i++) {
            $ip = '198.51.100.'.($i+1);
            $this->withServerVariables(['REMOTE_ADDR'=>$ip])->postJson('/api/don-hang',$payload)->assertUnprocessable();
        }
        $this->withServerVariables(['REMOTE_ADDR'=>'203.0.113.199'])
            ->postJson('/api/don-hang',$payload)->assertStatus(429)->assertHeader('Retry-After');
        $this->assertDatabaseCount('orders',0);
    }

    public function test_spoofed_forwarded_ip_is_not_trusted_without_configured_proxy(): void
    {
        $payload = ['customer_name'=>'QA','phone'=>'0900000000','address'=>'Test only','items'=>[['product_slug'=>'unknown','quantity'=>1]]];
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR'=>'203.0.113.10','HTTP_X_FORWARDED_FOR'=>'198.51.100.'.($i+1)])
                ->postJson('/api/don-hang',$payload)->assertUnprocessable();
        }
        $this->withServerVariables(['REMOTE_ADDR'=>'203.0.113.10','HTTP_X_FORWARDED_FOR'=>'198.51.100.99'])
            ->postJson('/api/don-hang',$payload)->assertStatus(429);
    }
}
