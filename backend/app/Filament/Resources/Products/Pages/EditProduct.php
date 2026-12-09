<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\StorefrontEntry;
use App\Support\ProductEditorial;
use App\Support\ProductGallery;
use App\Support\RedirectManager;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Filament omits hidden attributes, including a deliberately empty gallery.
        $data['details_html'] = $this->getRecord()->details_html;
        $data['gallery_images'] = $this->getRecord()->gallery_images;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $fresh = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            $oldSlug = $fresh->slug;
            $newSlug = $data['slug'] ?? $oldSlug;
            if ($oldSlug !== $newSlug) {
                RedirectManager::record('/giong-'.$oldSlug, '/giong-'.$newSlug, auth()->id());
                $editorial = ProductEditorial::ensure($fresh);
                if (StorefrontEntry::where('kind', 'product')->where('slug', 'giong-'.$newSlug)->exists()) {
                    throw ValidationException::withMessages(['data.slug' => 'Đường dẫn sản phẩm đã được sử dụng.']);
                }
                $metadata = $editorial->source_metadata ?? [];
                $metadata['slug'] = 'giong-'.$newSlug;
                $editorial->update(['slug' => 'giong-'.$newSlug, 'source_metadata' => $metadata]);
                // Slug is canonical, never silently change publicly deployed URL until release is reviewed.
            }
            $previousImages = [
                $fresh->cover_path,
                $fresh->social_image_path,
                ...array_column($fresh->gallery_images ?? [], 'path'),
            ];
            if (is_array($data['gallery_images'] ?? null)) {
                $data['gallery_images'] = ProductGallery::promoteNewUploads(
                    $fresh->gallery_images,
                    $data['gallery_images'],
                );
            }
            $fresh->update($data);
            $currentGallery = array_column($fresh->gallery_images ?? [], 'path');
            foreach ($previousImages as $previous) {
                if (! is_string($previous) || in_array($previous, [$fresh->cover_path, $fresh->social_image_path, ...$currentGallery], true)
                    || ! preg_match('~^products/(?:cover_path|social_image_path|gallery)/[a-f0-9-]{36}\.(?:webp|jpg)$~D', $previous)) {
                    continue;
                }
                DB::afterCommit(static function () use ($previous): void {
                    try {
                        if (! Product::withTrashed()->where('cover_path', $previous)->orWhere('social_image_path', $previous)
                            ->orWhereLike('gallery_images', '%'.basename($previous).'%')->exists()) {
                            Storage::disk('public')->delete($previous);
                        }
                    } catch (\Throwable $error) {
                        report($error);
                    }
                });
            }

            // Filament keeps the original model instance for the form after saving.
            // The locked instance above contains the new image paths and editor HTML,
            // so refresh the form's model too before Filament renders the saved state.
            $record->refresh();
            // gallery_images is hidden from attributesToArray(), so refresh this
            // field explicitly to make the saved upload available to FileUpload preview.
            $this->form->fillPartially(
                ['gallery_images' => $record->gallery_images],
                ['gallery_images'],
            );

            return $record;
        }, 3);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editEditorial')
                ->label('Biên tập trang sản phẩm')
                ->icon('heroicon-o-document-text')
                ->url(fn () => route('filament.admin.resources.trang-mo-ta-san-pham.edit', ['record' => ProductEditorial::ensure($this->record)->id])),
            Action::make('releaseInstructions')
                ->label('Cách đưa sản phẩm lên website')
                ->icon('heroicon-o-information-circle')
                ->modalHeading('Quy trình xuất bản có kiểm duyệt')
                ->modalDescription('1. Lưu sản phẩm và biên tập trang chi tiết. 2. Bật xuất bản. 3. Xuất bản nháp bằng lệnh release, kiểm tra nội dung, media và URL. 4. Chỉ áp dụng snapshot đã được duyệt và build Next.js. Thao tác lưu trong Admin không tự deploy website.')
                ->modalSubmitAction(false),
        ];
    }
}
