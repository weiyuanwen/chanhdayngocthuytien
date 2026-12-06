<?php

namespace App\Support;

use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class AdminImageUpload
{
    public static function configure(FileUpload $upload, int $width, int $height, ?string $ratio = null, bool $jpeg = false): FileUpload
    {
        $upload->image()->imageEditor()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(5120)
            ->imageResizeTargetWidth((string) $width)
            ->imageResizeTargetHeight((string) $height)
            ->imageResizeUpscale(false)
            ->imageResizeMode('contain');

        if ($ratio !== null) {
            $upload->imageEditorAspectRatios([$ratio]);
        }

        return $upload->saveUploadedFileUsing(
            fn (FileUpload $component, TemporaryUploadedFile $file): string => self::store($component, $file, $width, $height, $ratio !== null, $jpeg)
        );
    }

    private static function store(FileUpload $component, TemporaryUploadedFile $file, int $width, int $height, bool $crop, bool $jpeg): string
    {
        $source = $file->getRealPath();
        $size = $source ? @getimagesize($source) : false;
        if (! $size || $size[0] * $size[1] > 24_000_000
            || ! in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages([
                $component->getStatePath() => 'Chọn ảnh JPG, PNG hoặc WebP hợp lệ, tối đa 24 triệu điểm ảnh.',
            ]);
        }

        $driver = extension_loaded('gd') && (imagetypes() & IMG_WEBP) ? GdDriver::class : ImagickDriver::class;
        if ($driver === ImagickDriver::class && ! extension_loaded('imagick')) {
            throw ValidationException::withMessages([
                $component->getStatePath() => 'Máy chủ chưa bật bộ xử lý ảnh GD có WebP hoặc Imagick.',
            ]);
        }

        try {
            $image = (new ImageManager($driver, decodeAnimation: false, strip: true))->read($source);
        } catch (DecoderException) {
            throw ValidationException::withMessages([
                $component->getStatePath() => 'Không đọc được ảnh. Hãy thử tải ảnh khác.',
            ]);
        }

        if ($crop) {
            $image->cover($width, $height);
        } else {
            $image->scaleDown($width, $height);
        }

        $encoded = $jpeg ? $image->toJpeg(quality: 82) : $image->toWebp(quality: 82);
        $path = trim($component->getDirectory() ?? '', '/').'/'.Str::uuid().($jpeg ? '.jpg' : '.webp');

        if (! $component->getDisk()->put($path, (string) $encoded, $component->getVisibility())) {
            throw ValidationException::withMessages([
                $component->getStatePath() => 'Không lưu được ảnh. Vui lòng thử lại.',
            ]);
        }

        return $path;
    }
}
