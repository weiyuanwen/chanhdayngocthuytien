<?php

namespace App\Support;

final class SiteDomain
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return preg_replace_callback(
            '~(?<![\w.@-])(?:https?://)?(?:(?:www\.)?chanhdayngocthuytien\.com|staging\.chanhdayngocthuytien\.vn)(?![\w-]|\.[\w-])~i',
            fn (array $match): string => (str_contains($match[0], '://') ? 'https://' : '').'chanhdayngocthuytien.vn',
            $value,
        );
    }
}
