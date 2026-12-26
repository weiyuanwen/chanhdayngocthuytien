<?php

namespace Tests\Unit;

use App\Support\ConsultationSpamFilter;
use Tests\TestCase;

class ConsultationSpamFilterTest extends TestCase
{
    public function test_flags_a_phone_number_of_all_identical_digits(): void
    {
        $this->assertTrue(ConsultationSpamFilter::isFakePhone('0999999999'));
    }

    public function test_flags_an_ascending_sequence(): void
    {
        $this->assertTrue(ConsultationSpamFilter::isFakePhone('0123456789'));
    }

    public function test_does_not_flag_a_normal_phone_number(): void
    {
        $this->assertFalse(ConsultationSpamFilter::isFakePhone('0900000000'));
        $this->assertFalse(ConsultationSpamFilter::isFakePhone('84912345678'));
    }

    public function test_flags_a_message_containing_a_link(): void
    {
        $this->assertTrue(ConsultationSpamFilter::containsPromotionalLink('Trải nghiệm miễn phí tại https://app.gopany.com/r/NGUYEN40'));
        $this->assertTrue(ConsultationSpamFilter::containsPromotionalLink('Xem thêm ở www.example.com nhé'));
    }

    public function test_does_not_flag_an_ordinary_message(): void
    {
        $this->assertFalse(ConsultationSpamFilter::containsPromotionalLink('Tôi muốn hỏi giá giống chanh dây NTT One'));
    }
}
