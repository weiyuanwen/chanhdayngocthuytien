<?php

namespace App\Support;

final class EditorialReviewFingerprint
{
    public const FIELDS = [
        'title', 'body', 'excerpt', 'content_blocks', 'seo_title',
        'seo_description', 'focus_keyphrase', 'is_published',
    ];

    public const WRITABLE = [
        'content_blocks', 'seo_title', 'seo_description', 'focus_keyphrase', 'is_published',
    ];

    public static function hash(array $row): string
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            $value = $row[$field] ?? null;
            if ($field === 'content_blocks' && is_string($value)) {
                $value = json_decode($value, false, 512, JSON_THROW_ON_ERROR);
            }
            if ($field === 'is_published') {
                $value = (bool) $value;
            }
            $values[$field] = self::sortObjects($value);
        }

        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION));
    }

    public static function fieldHashes(array $row): array
    {
        $hashes = [];
        foreach (self::FIELDS as $field) {
            $hashes[$field] = self::hash([$field => $row[$field] ?? null]);
        }

        return $hashes;
    }

    private static function sortObjects(mixed $value): mixed
    {
        if (is_object($value)) {
            $properties = get_object_vars($value);
            ksort($properties, SORT_STRING);

            return (object) array_map(self::sortObjects(...), $properties);
        }
        if (is_array($value)) {
            if (! array_is_list($value)) {
                ksort($value, SORT_STRING);
            }

            return array_map(self::sortObjects(...), $value);
        }

        return $value;
    }
}
