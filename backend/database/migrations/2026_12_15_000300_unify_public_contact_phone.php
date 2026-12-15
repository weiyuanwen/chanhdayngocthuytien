<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'articles' => ['title', 'excerpt', 'body', 'content_blocks', 'seo_title', 'seo_description', 'social_title', 'social_description'],
            'homepage_content' => ['draft', 'published'],
            'products' => ['description', 'details_html'],
            'storefront_entries' => ['title', 'summary', 'body', 'source_metadata'],
            'website_settings' => ['options'],
        ];

        foreach ($columns as $table => $fields) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($fields as $field) {
                if (! Schema::hasColumn($table, $field)) {
                    continue;
                }

                DB::table($table)
                    ->whereNotNull($field)
                    ->select(['id', $field])
                    ->orderBy('id')
                    ->chunkById(100, function ($rows) use ($field, $table): void {
                        foreach ($rows as $row) {
                            $cleaned = $this->cleanValue($row->{$field});
                            if ($cleaned !== $row->{$field}) {
                                DB::table($table)->where('id', $row->id)->update([$field => $cleaned]);
                            }
                        }
                    });
            }
        }
    }

    private function cleanValue(mixed $value): mixed
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->cleanValue($item);
            }

            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $cleaned = $this->cleanValue($decoded);
            return $cleaned === $decoded
                ? $value
                : json_encode($cleaned, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $value = preg_replace('/0966(?:[\s.\-]*92)(?:[\s.\-]*67)?[\s.\-]*78/u', '0987 35 81 81', $value) ?? $value;
        $value = str_replace(['0987 35 8181', '0987358181'], '0987 35 81 81', $value);
        $value = preg_replace('/tel:\s*0987 35 81 81/u', 'tel:0987358181', $value) ?? $value;
        $value = str_replace(['Hotline kỹ thuật:', 'Kỹ thuật:</strong>'], ['Chăm sóc khách hàng:', 'Chăm sóc khách hàng:</strong>'], $value);
        $value = preg_replace('/(0987 35 81 81)\s*[\/–-]\s*0987 35 81 81/u', '$1', $value) ?? $value;
        $value = preg_replace('/<\/a>\s*\/\s*<a href="tel:0987358181">0987 35 81 81<\/a>/u', '</a>', $value) ?? $value;

        return $value;
    }

    public function down(): void
    {
        // This public content cleanup is intentionally irreversible; reversing it would restore a retired phone number.
    }
};
