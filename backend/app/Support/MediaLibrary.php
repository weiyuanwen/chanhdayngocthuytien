<?php

namespace App\Support;

use App\Models\MediaAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Exceptions\RuntimeException as ImageException;
use Intervention\Image\ImageManager;

final class MediaLibrary
{
    public const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/avif' => 'avif'];

    public const EDITORIAL_PATH = 'editorial/[a-f0-9]{2}/(?:[a-f0-9]{12}|[a-f0-9]{64})\.(?:jpg|png|webp|avif)';

    public static function shortPath(string $digest, string $mime): string
    {
        return 'editorial/'.substr($digest, 0, 2).'/'.substr($digest, 0, 12).'.'.self::MIMES[$mime];
    }

    public static function findByPublishedPath(string $path): ?MediaAsset
    {
        $asset = MediaAsset::query()->where('path', $path)->first();
        if ($asset || ! preg_match('~^editorial/([a-f0-9]{2})/([a-f0-9]{64})\.(jpg|png|webp|avif)$~D', $path, $parts)
            || ! str_starts_with($parts[2], $parts[1])) {
            return $asset;
        }

        // A shortened file keeps its old path available to articles already using it.
        return MediaAsset::query()->where('sha256', $parts[2])
            ->where('mime_type', array_search($parts[3], self::MIMES, true))->first();
    }

    public static function previewPath(string $digest, string $source, int $edge): ?string
    {
        $cachePath = Storage::disk('local')->path('media-previews/v1/'.$edge.'/'.$digest.'.webp');
        if (is_file($cachePath)) {
            return $cachePath;
        }

        $size = @getimagesize($source);
        if (! $size || $size[0] * $size[1] > 24_000_000 || ! isset(self::MIMES[$size['mime']])) {
            return null;
        }

        $originalBytes = filesize($source);
        if (max($size[0], $size[1]) <= $edge && $originalBytes <= 12_288) {
            return null;
        }

        $gdSupportsImage = extension_loaded('gd') && function_exists('imagewebp')
            && ($size['mime'] !== 'image/avif' || function_exists('imagecreatefromavif'));

        if (! $gdSupportsImage && ! extension_loaded('imagick')) {
            return null;
        }

        try {
            $image = (new ImageManager($gdSupportsImage ? GdDriver::class : ImagickDriver::class, decodeAnimation: false, strip: true))
                ->read($source);
            $encoded = (string) $image->scaleDown($edge, $edge)->toWebp(quality: 78);
        } catch (ImageException) {
            return null;
        }

        if ($encoded === '' || strlen($encoded) >= $originalBytes) {
            return null;
        }

        File::ensureDirectoryExists(dirname($cachePath));
        File::replace($cachePath, $encoded);

        return $cachePath;
    }

    public static function register(UploadedFile $file, ?int $userId = null): MediaAsset
    {
        if (! $file->isValid() || $file->getSize() > 8 * 1024 * 1024 || $file->getSize() < 1) {
            throw ValidationException::withMessages(['file' => 'Ảnh phải hợp lệ, không rỗng và nhỏ hơn 8 MB.']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (! isset(self::MIMES[$mime]) || ! @getimagesize($file->getRealPath())) {
            throw ValidationException::withMessages(['file' => 'Chỉ cho phép ảnh JPEG, PNG, WebP, AVIF hợp lệ.']);
        }

        return self::store($file->getRealPath(), $file->getClientOriginalName(), $mime, $file->getSize(), $userId);
    }

    public static function registerWebp(UploadedFile $file, ?int $userId = null, string $destination = 'r2'): MediaAsset
    {
        if (! $file->isValid() || $file->getSize() > 8 * 1024 * 1024 || $file->getSize() < 1) {
            throw ValidationException::withMessages(['upload' => 'Ảnh phải hợp lệ, không rỗng và nhỏ hơn 8 MB.']);
        }

        $source = $file->getRealPath();
        $size = $source ? @getimagesize($source) : false;
        if (! $size || ! isset(self::MIMES[$size['mime']]) || $size[0] * $size[1] > 24_000_000) {
            throw ValidationException::withMessages(['upload' => 'Chỉ nhận ảnh JPEG, PNG, WebP hoặc AVIF hợp lệ, tối đa 24 triệu điểm ảnh.']);
        }

        $gdSupportsImage = extension_loaded('gd') && function_exists('imagewebp')
            && ($size['mime'] !== 'image/avif' || function_exists('imagecreatefromavif'));
        if (! $gdSupportsImage && ! extension_loaded('imagick')) {
            throw ValidationException::withMessages(['upload' => 'Máy chủ chưa có bộ xử lý để chuyển ảnh sang WebP.']);
        }

        try {
            $image = (new ImageManager($gdSupportsImage ? GdDriver::class : ImagickDriver::class, decodeAnimation: false, strip: true))
                ->read($source)
                ->toWebp(quality: 82);
            $encoded = (string) $image;
        } catch (ImageException) {
            throw ValidationException::withMessages(['upload' => 'Không đọc hoặc chuyển được ảnh sang WebP. Hãy thử ảnh khác.']);
        }

        if ($encoded === '' || strlen($encoded) > 8 * 1024 * 1024) {
            throw ValidationException::withMessages(['upload' => 'Ảnh WebP sau khi chuyển phải nhỏ hơn 8 MB.']);
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'ntt-cover-');
        if ($temporaryPath === false) {
            throw ValidationException::withMessages(['upload' => 'Không thể xử lý ảnh lúc này. Hãy thử lại.']);
        }

        try {
            if (file_put_contents($temporaryPath, $encoded) !== strlen($encoded)) {
                throw ValidationException::withMessages(['upload' => 'Không thể xử lý ảnh lúc này. Hãy thử lại.']);
            }

            $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.webp';

            return self::store($temporaryPath, $filename, 'image/webp', strlen($encoded), $userId, destination: $destination);
        } finally {
            @unlink($temporaryPath);
        }
    }

    public static function registerStored(string $source, ?int $userId = null, ?string $destination = null, bool $rejectDuplicate = false): MediaAsset
    {
        $disk = Storage::disk('public');
        if (! preg_match('~^editorial/incoming/[a-zA-Z0-9_.-]+$~D', $source) || ! $disk->exists($source)) {
            throw ValidationException::withMessages(['upload' => 'Không tìm thấy ảnh tải lên.']);
        }
        $size = $disk->size($source);
        if ($size < 1 || $size > 8 * 1024 * 1024) {
            $disk->delete($source);
            throw ValidationException::withMessages(['upload' => 'Ảnh phải nhỏ hơn 8 MB.']);
        }
        $fullPath = $disk->path($source);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($fullPath);
        if (! isset(self::MIMES[$mime]) || ! @getimagesize($fullPath)) {
            $disk->delete($source);
            throw ValidationException::withMessages(['upload' => 'Tệp không phải ảnh an toàn.']);
        }
        $asset = self::store($fullPath, basename($source), $mime, $size, $userId, $destination, rejectDuplicate: $rejectDuplicate);
        $disk->delete($source);

        return $asset;
    }

    private static function store(string $source, string $filename, string $mime, int $size, ?int $userId, ?string $destination = null, bool $rejectDuplicate = false): MediaAsset
    {
        $digest = hash_file('sha256', $source);
        $shortPath = self::shortPath($digest, $mime);

        return Cache::lock('editorial-media:'.$shortPath, 60)->block(10, function () use ($source, $filename, $mime, $size, $userId, $digest, $shortPath, $destination, $rejectDuplicate): MediaAsset {
            $disk = Storage::disk('public');
            $existing = MediaAsset::query()->where('sha256', $digest)->first();
            if ($existing && $rejectDuplicate) {
                $message = $existing->archived_at
                    ? 'Ảnh này đã có trong mục Đã xóa tạm. Hãy khôi phục ảnh để dùng lại.'
                    : 'Ảnh này đã có trong Thư viện ảnh. Hãy sao chép liên kết từ ảnh hiện có.';

                throw ValidationException::withMessages(['data.upload' => $message]);
            }

            $path = $existing?->path ?? $shortPath;

            if (! $existing && (MediaAsset::query()->where('path', $path)->exists()
                || ($disk->exists($path) && hash_file('sha256', $disk->path($path)) !== $digest))) {
                // A prefix collision still gets a unique path using the full digest.
                $path = 'editorial/'.substr($digest, 0, 2).'/'.$digest.'.'.self::MIMES[$mime];
            }

            $target = $disk->path($path);
            if (! $disk->exists($path)) {
                $contents = file_get_contents($source);
                if ($contents === false || hash('sha256', $contents) !== $digest) {
                    throw new \RuntimeException('Tệp ảnh tải lên không khớp mã kiểm tra.');
                }

                File::ensureDirectoryExists(dirname($target));
                File::replace($target, $contents);
            }

            if (hash_file('sha256', $target) !== $digest) {
                throw new \RuntimeException('Tệp ảnh đã lưu không khớp mã kiểm tra.');
            }

            try {
                $remote = $existing?->disk === 'r2' || ($destination !== 'public'
                    && R2Media::upload($path, $target, $mime, force: $destination === 'r2'));
            } catch (\Exception $error) {
                $message = 'Không tải được ảnh lên Cloudflare R2. Hãy kiểm tra cấu hình trong Cài đặt.';
                for ($cause = $error; $cause !== null; $cause = $cause->getPrevious()) {
                    if ($cause instanceof \Aws\Exception\AwsException && $cause->getAwsErrorCode() === 'AccessDenied') {
                        $message = 'Cloudflare R2 từ chối ghi ảnh. Hãy dùng cặp khóa có quyền Object Read & Write trên kho ảnh đã chọn.';
                        break;
                    }
                }

                throw ValidationException::withMessages(['upload' => $message, 'data.upload' => $message]);
            }

            if ($existing) {
                if ($remote && $existing->disk !== 'r2') {
                    $existing->update(['disk' => 'r2']);
                }
                if ($existing->archived_at) {
                    $existing->update(['archived_at' => null]);
                }

                return $existing;
            }

            return MediaAsset::create([
                'sha256' => $digest, 'disk' => $remote ? 'r2' : 'public', 'path' => $path, 'filename' => mb_substr($filename, 0, 250),
                'mime_type' => $mime, 'size_bytes' => $size, 'uploaded_by' => $userId,
            ]);
        });
    }
}
