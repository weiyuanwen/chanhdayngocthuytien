<?php

namespace App\Support;

use App\Models\MediaAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class MediaLibrary
{
    public const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/avif' => 'avif'];

    public static function register(UploadedFile $file, ?int $userId = null): MediaAsset
    {
        if (! $file->isValid() || $file->getSize() > 8 * 1024 * 1024 || $file->getSize() < 1) {
            throw ValidationException::withMessages(['file' => 'Ảnh phải hợp lệ, không rỗng và nhỏ hơn 8 MB.']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (! isset(self::MIMES[$mime]) || ! @getimagesize($file->getRealPath())) {
            throw ValidationException::withMessages(['file' => 'Chỉ cho phép ảnh JPEG, PNG, WebP, AVIF hợp lệ.']);
        }
        $digest = hash_file('sha256', $file->getRealPath());
        $existing = MediaAsset::query()->where('sha256', $digest)->first();
        $path = 'editorial/'.substr($digest, 0, 2).'/'.$digest.'.'.self::MIMES[$mime];
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            $stream = fopen($file->getRealPath(), 'rb');
            try {
                if (! $disk->put($path, $stream)) {
                    throw new \RuntimeException('Không thể lưu ảnh đã kiểm tra.');
                }
            } finally {
                fclose($stream);
            }
        }
        if (hash_file('sha256', $disk->path($path)) !== $digest) {
            throw new \RuntimeException('Tệp ảnh đã lưu không khớp mã kiểm tra.');
        }
        if ($existing) {
            if ($existing->archived_at) {
                $existing->update(['archived_at' => null]);
            }

            return $existing;
        }

        return MediaAsset::firstOrCreate(['sha256' => $digest], [
            'disk' => 'public', 'path' => $path, 'filename' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime_type' => $mime, 'size_bytes' => $file->getSize(), 'uploaded_by' => $userId,
        ]);
    }

    public static function registerStored(string $source, ?int $userId = null): MediaAsset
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
        $digest = hash_file('sha256', $fullPath);
        $path = 'editorial/'.substr($digest, 0, 2).'/'.$digest.'.'.self::MIMES[$mime];
        $existing = MediaAsset::query()->where('sha256', $digest)->first();
        if (! $disk->exists($path)) {
            $disk->makeDirectory(dirname($path));
            if (! $disk->move($source, $path)) {
                throw new \RuntimeException('Không thể lưu ảnh đã kiểm tra.');
            }
        } else {
            $disk->delete($source);
        }
        if (hash_file('sha256', $disk->path($path)) !== $digest) {
            throw new \RuntimeException('Tệp ảnh đã lưu không khớp mã kiểm tra.');
        }
        if ($existing) {
            if ($existing->archived_at) {
                $existing->update(['archived_at' => null]);
            }

            return $existing;
        }

        return MediaAsset::firstOrCreate(['sha256' => $digest], [
            'disk' => 'public', 'path' => $path, 'filename' => basename($source),
            'mime_type' => $mime, 'size_bytes' => $size, 'uploaded_by' => $userId,
        ]);
    }
}
