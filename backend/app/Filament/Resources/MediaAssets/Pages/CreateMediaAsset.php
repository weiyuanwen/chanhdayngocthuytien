<?php

namespace App\Filament\Resources\MediaAssets\Pages;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Support\MediaLibrary;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMediaAsset extends CreateRecord
{
    protected static string $resource = MediaAssetResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return tap(MediaLibrary::registerStored($data['upload'], auth()->id()), function ($asset) use ($data) {
            if (filled($data['alt_text'] ?? null)) {
                $asset->update(['alt_text' => $data['alt_text']]);
            }
        });
    }
}
