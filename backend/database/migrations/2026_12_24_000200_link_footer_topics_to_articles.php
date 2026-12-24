<?php

use App\Models\HomepageContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TARGETS = [
        'Kỹ Thuật Trồng Chanh Dây' => '/bai-viet/cach-trong-chanh-day-dung-ky-thuat',
        'Chăm Sóc Chanh Dây' => '/bai-viet/cham-soc-chanh-day-mua-nang',
        'Bệnh Hại Chanh Dây' => '/bai-viet/benh-chanh-day-thuong-gap',
        'Dinh Dưỡng Chanh Dây' => '/bai-viet/bon-phan-chanh-day',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $record = HomepageContent::query()->lockForUpdate()->find(1);
            if (! $record) {
                return;
            }

            foreach (['draft', 'published'] as $version) {
                $content = $record->{$version};
                if (! isset($content['footer_groups'])) {
                    continue;
                }

                // Only replace the generic list link; keep any link staff already changed.
                foreach ($content['footer_groups'] as &$group) {
                    foreach ($group['links'] ?? [] as $index => $link) {
                        if (($link['href'] ?? null) === '/bai-viet' && isset(self::TARGETS[$link['label'] ?? ''])) {
                            $group['links'][$index]['href'] = self::TARGETS[$link['label']];
                        }
                    }
                }
                unset($group);
                $record->{$version} = $content;
            }

            $record->save();
        });
    }

    public function down(): void
    {
        // Retain any staff edits to the menu.
    }
};
