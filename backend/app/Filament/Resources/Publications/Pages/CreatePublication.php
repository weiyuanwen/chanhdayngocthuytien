<?php

namespace App\Filament\Resources\Publications\Pages;

use App\Filament\Resources\Publications\PublicationResource;
use App\Support\PublicationService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePublication extends CreateRecord
{
    protected static string $resource = PublicationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return PublicationService::createCandidate(auth()->user(), $data['snapshot']);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->record?->status === 'review'
            ? 'Đã tạo candidate — kiểm tra SHA trước khi duyệt'
            : 'Candidate không hợp lệ — xem thông báo lỗi trong danh sách';
    }
}
