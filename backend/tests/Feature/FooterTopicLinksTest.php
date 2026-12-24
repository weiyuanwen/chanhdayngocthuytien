<?php

namespace Tests\Feature;

use App\Models\HomepageContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterTopicLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_updates_generic_topic_links_and_keeps_staff_edits(): void
    {
        $groups = [['label' => 'KIẾN THỨC', 'visible' => true, 'links' => [
            ['label' => 'Bệnh Hại Chanh Dây', 'href' => '/bai-viet', 'visible' => true],
            ['label' => 'Chăm Sóc Chanh Dây', 'href' => '/lien-he', 'visible' => true],
            ['label' => 'Tất cả bài', 'href' => '/bai-viet', 'visible' => true],
        ]]];
        $record = HomepageContent::find(1) ?? new HomepageContent;
        $record->forceFill(['id' => 1, 'draft' => ['footer_groups' => $groups], 'published' => ['footer_groups' => $groups]])->save();

        (require database_path('migrations/2026_12_24_000200_link_footer_topics_to_articles.php'))->up();

        foreach (['draft', 'published'] as $version) {
            $this->assertSame(
                ['/bai-viet/benh-chanh-day-thuong-gap', '/lien-he', '/bai-viet'],
                array_column($record->fresh()->{$version}['footer_groups'][0]['links'], 'href'),
            );
        }
    }

    public function test_mobile_homepage_canonical_points_to_the_main_site(): void
    {
        $this->withoutVite();
        $this->get('/')->assertOk()->assertSee('<link rel="canonical" href="https://chanhdayngocthuytien.vn">', false);
    }
}
