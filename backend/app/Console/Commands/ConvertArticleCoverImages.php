<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\WebsiteSetting;
use App\Support\MediaLibrary;
use App\Support\R2Media;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;

class ConvertArticleCoverImages extends Command
{
    protected $signature = 'images:convert-covers {--dry-run}';

    protected $description = 'Chuyển ảnh bìa bài viết còn PNG/JPG sang WebP qua R2 (SEO: giảm LCP)';

    public function handle(): int
    {
        $setting = WebsiteSetting::current();
        $articles = Article::query()->whereNotNull('image_url')
            ->where('image_url', 'not like', '%.webp')
            ->get(['id', 'slug', 'image_url']);

        if ($articles->isEmpty()) {
            $this->info('Không có ảnh bìa nào cần chuyển.');

            return self::SUCCESS;
        }

        foreach ($articles as $article) {
            $this->line("{$article->slug}: {$article->image_url}");
            if ($this->option('dry-run')) {
                continue;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'cover-src-').'.'.(pathinfo($article->image_url, PATHINFO_EXTENSION) ?: 'png');
            try {
                $bytes = @file_get_contents($article->image_url);
                if ($bytes === false) {
                    $this->error("  tải ảnh gốc thất bại, bỏ qua {$article->slug}");

                    continue;
                }
                file_put_contents($tmp, $bytes);
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);

                $uploaded = new UploadedFile($tmp, basename($tmp), $mime, null, true);
                $asset = MediaLibrary::registerWebp($uploaded, null, 'r2');
                $newUrl = R2Media::publicUrl($setting, $asset->path);

                if (! $newUrl) {
                    $this->error("  không tạo được URL công khai, bỏ qua {$article->slug}");

                    continue;
                }

                $article->update(['image_url' => $newUrl]);
                $this->info("  -> {$newUrl}");
            } catch (\Throwable $e) {
                $this->error("  lỗi: {$e->getMessage()}");
            } finally {
                @unlink($tmp);
            }
        }

        return self::SUCCESS;
    }
}
