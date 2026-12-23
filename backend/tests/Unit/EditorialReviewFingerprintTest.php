<?php

namespace Tests\Unit;

use App\Support\EditorialReviewFingerprint;
use PHPUnit\Framework\TestCase;

final class EditorialReviewFingerprintTest extends TestCase
{
    public function test_json_object_order_and_database_boolean_types_do_not_change_the_hash(): void
    {
        $first = ['content_blocks' => '[{"type":"rich_text","data":{"html":"Hello","alt":"A"}}]', 'is_published' => 1];
        $second = ['content_blocks' => '[{"data":{"alt":"A","html":"Hello"},"type":"rich_text"}]', 'is_published' => true];

        self::assertSame(EditorialReviewFingerprint::hash($first), EditorialReviewFingerprint::hash($second));
    }

    public function test_field_hashes_identify_only_changed_fields(): void
    {
        $first = EditorialReviewFingerprint::fieldHashes(['title' => 'Original', 'content_blocks' => '[]']);
        $second = EditorialReviewFingerprint::fieldHashes(['title' => 'Edited', 'content_blocks' => '[]']);

        self::assertNotSame($first['title'], $second['title']);
        self::assertSame($first['content_blocks'], $second['content_blocks']);
    }

    public function test_editorial_changes_change_the_hash(): void
    {
        $first = ['title' => 'Original', 'content_blocks' => '[]'];
        $second = ['title' => 'Edited', 'content_blocks' => '[]'];

        self::assertNotSame(EditorialReviewFingerprint::hash($first), EditorialReviewFingerprint::hash($second));
    }
}
