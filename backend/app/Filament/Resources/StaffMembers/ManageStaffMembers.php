<?php

namespace App\Filament\Resources\StaffMembers;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageStaffMembers extends ManageRecords
{
    protected static string $resource = StaffMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Thêm nhân viên')];
    }
}
