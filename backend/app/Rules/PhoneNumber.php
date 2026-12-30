<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** 10 digits starting with 0, or 11 digits starting with 84. Spaces, dots, dashes, brackets and a leading + are ignored. */
final class PhoneNumber implements ValidationRule
{
    /** $saved is the number already on the record: old ones that break the rule must not block other edits. */
    public function __construct(private ?string $saved = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (filled($this->saved) && $value === $this->saved) {
            return;
        }
        if (! preg_match('/^(?:0|84)\d{9}$/D', preg_replace('/^\+(?=84)|[\s.()-]/', '', (string) $value))) {
            $fail('Số điện thoại phải có 10 số bắt đầu bằng 0, hoặc 11 số bắt đầu bằng 84.');
        }
    }
}
