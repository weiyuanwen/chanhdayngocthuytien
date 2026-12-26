<?php

namespace App\Support;

use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Storage;

final class R2Media
{
    /** @var (callable(WebsiteSetting): object)|null Test seam; never set outside tests. */
    public static $diskFactory = null;

    public static function canConnect(WebsiteSetting $setting): bool
    {
        try {
            $disk = self::disk($setting);
            $disk->getClient()->listObjectsV2(['Bucket' => $disk->getConfig()['bucket'], 'MaxKeys' => 1]);
        } catch (\Throwable) {
            return false;
        }

        return true;
    }

    public static function disk(WebsiteSetting $setting): object
    {
        if (self::$diskFactory) {
            return (self::$diskFactory)($setting);
        }

        $options = $setting->options ?? [];
        $credentials = $setting->r2_credentials ?? [];

        foreach ([$options['r2_account_id'] ?? null, $options['r2_bucket'] ?? null, $credentials['key'] ?? null, $credentials['secret'] ?? null] as $value) {
            if (blank($value)) {
                throw new \RuntimeException('Thiếu cấu hình Cloudflare R2.');
            }
        }

        return Storage::build([
            'driver' => 's3',
            'endpoint' => 'https://'.$options['r2_account_id'].'.r2.cloudflarestorage.com',
            'region' => 'auto',
            'bucket' => $options['r2_bucket'],
            'key' => $credentials['key'],
            'secret' => $credentials['secret'],
            'use_path_style_endpoint' => true,
            'throw' => true,
        ]);
    }

    public static function publicUrl(WebsiteSetting $setting, string $path): ?string
    {
        $host = $setting->options['r2_public_host'] ?? null;

        return $host ? 'https://'.$host.'/'.$path : null;
    }

    public static function upload(string $path, string $source, string $mime, bool $force = false): bool
    {
        $setting = WebsiteSetting::current();
        if (! $force && empty($setting->options['r2_enabled'])) {
            return false;
        }

        $stream = fopen($source, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Không đọc được tệp ảnh.');
        }

        try {
            if (! self::disk($setting)->put($path, $stream, [
                'ContentType' => $mime,
                'CacheControl' => 'public, max-age=31536000, immutable',
            ])) {
                throw new \RuntimeException('Không ghi được ảnh lên R2.');
            }
        } finally {
            fclose($stream);
        }

        return true;
    }
}
