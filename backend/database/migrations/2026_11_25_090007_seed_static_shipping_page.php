<?php

use App\Models\HomepageContent;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $row = HomepageContent::find(1);
        if (! $row) {
            $row = new HomepageContent;
            $row->id = 1;
        }

        foreach (['draft', 'published'] as $field) {
            $content = $row->{$field} ?? HomepageContent::DEFAULTS;
            if (! array_key_exists('static_pages', $content)) {
                $content['static_pages'] = config('static_pages.initial');
                $row->{$field} = $content;
            }
        }

        $row->save();
    }

    public function down(): void
    {
        // Keep policy content, which staff may have edited since the import.
    }
};
