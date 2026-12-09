<?php

namespace App\Filament\Resources\Accounts;

use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAccounts extends ManageRecords
{
    protected static string $resource = AccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tạo tài khoản')
                ->using(fn (array $data): User => AccountResource::saveAccount(new User, $data)),
        ];
    }
}
