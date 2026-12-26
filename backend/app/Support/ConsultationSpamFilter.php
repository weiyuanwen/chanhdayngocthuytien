<?php

namespace App\Support;

final class ConsultationSpamFilter
{
    public static function isFakePhone(string $digits): bool
    {
        $subscriber = substr($digits, -9);
        if (strlen($subscriber) < 9) {
            return false;
        }
        if (strlen(count_chars($subscriber, 3)) === 1) {
            return true;
        }

        return in_array($subscriber, ['123456789', '987654321'], true);
    }

    public static function containsPromotionalLink(string $message): bool
    {
        return (bool) preg_match('#https?://|www\.#i', $message);
    }
}
