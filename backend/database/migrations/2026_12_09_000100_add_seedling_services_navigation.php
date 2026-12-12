<?php

use App\Models\HomepageContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $service = collect(config('navigation.header_groups'))->firstWhere('label', 'Dịch vụ');
        $pages = json_decode(file_get_contents(database_path('data/seedling-service-pages.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($service, $pages): void {
            $record = HomepageContent::query()->lockForUpdate()->findOrFail(1);

            foreach (['draft', 'published'] as $version) {
                $content = $record->{$version} ?? [];
                $groups = $content['header_groups'] ?? config('navigation.header_groups');
                if (! collect($groups)->contains('label', 'Dịch vụ')) {
                    $position = collect($groups)->search(fn (array $group) => $group['label'] === 'Kỹ thuật');
                    array_splice($groups, $position === false ? count($groups) : $position, 0, [$service]);
                }

                $existing = collect($content['static_pages'] ?? config('static_pages.initial', []));
                $content['static_pages'] = $existing
                    ->concat(collect($pages)->reject(fn (array $page) => $existing->contains('slug', $page['slug'])))
                    ->values()->all();
                $content['header_groups'] = $groups;
                $record->{$version} = $content;
            }

            $record->save();
        });
    }

    public function down(): void
    {
        // Retain any staff edits to the menu and static pages.
    }
};
