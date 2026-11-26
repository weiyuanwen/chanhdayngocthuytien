<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use App\Support\RedirectManager;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $fresh = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            if (($data['slug'] ?? $fresh->slug) !== $fresh->slug) {
                RedirectManager::record('/bai-viet/'.$fresh->slug, '/bai-viet/'.$data['slug'], auth()->id());
            }
            $fresh->update($data);

            return $fresh;
        }, 3);
    }
}
