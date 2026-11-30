<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $articles = json_decode(file_get_contents(database_path('data/journal.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($articles as $article) {
            $article['content_blocks'] = json_encode($article['content_blocks'], JSON_THROW_ON_ERROR);
            $existing = DB::table('articles')->where('slug', $article['slug'])->first();

            if (! $existing) {
                DB::table('articles')->insert([...$article, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()]);
            } elseif (! $existing->content_blocks && ! $existing->body && $existing->excerpt === 'Bài viết tham khảo từ website chính thức Ngọc Thủy Tiên.') {
                DB::table('articles')->where('id', $existing->id)->update($article);
            }
        }
    }

    public function down(): void
    {
        // Imported articles may have been edited after migration. Keep their records.
    }
};
