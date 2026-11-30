<?php

use App\Models\HomepageContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $page = [
            'title' => 'Chính sách giá',
            'slug' => 'chinh-sach-gia',
            'summary' => 'Nguyên tắc báo giá cây giống, chi phí giao hàng và giá dành cho đại lý.',
            'source_url' => null,
            'visible' => true,
            'body' => file_get_contents(database_path('data/pricing-policy.html')),
        ];

        DB::transaction(function () use ($page): void {
            $record = HomepageContent::query()->lockForUpdate()->findOrFail(1);

            foreach (['draft', 'published'] as $version) {
                $content = $record->{$version} ?? HomepageContent::DEFAULTS;
                $pages = $content['static_pages'] ?? config('static_pages.initial', []);

                if (! collect($pages)->contains('slug', $page['slug'])) {
                    $pages[] = $page;
                    $content['static_pages'] = $pages;
                    $record->{$version} = $content;
                }
            }

            $record->save();
        });
    }

    public function down(): void
    {
        // Keep staff edits to the imported policy.
    }
};
