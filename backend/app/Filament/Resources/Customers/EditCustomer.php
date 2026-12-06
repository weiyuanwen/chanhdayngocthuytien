<?php

namespace App\Filament\Resources\Customers;

use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use App\Models\Customer;

class EditCustomer extends EditRecord
{
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Ẩn khách hàng')
                ->modalDescription(fn (Customer $record): string => $record->acquisition_channel === 'website'
                    ? 'Khách có nguồn Website được bảo vệ. Nhập mật khẩu xác nhận để ẩn hồ sơ; dữ liệu vẫn được lưu trong thùng rác.'
                    : 'Hồ sơ sẽ được ẩn khỏi danh sách. Dữ liệu vẫn được lưu trong thùng rác.')
                ->modalSubmitActionLabel('Ẩn khỏi danh sách')
                ->successNotificationTitle('Đã ẩn khách hàng')
                ->form(fn (Customer $record): array => $record->acquisition_channel === 'website'
                    ? [
                        TextInput::make('website_delete_password')
                            ->label('Mật khẩu xác nhận')
                            ->password()
                            ->autocomplete('new-password')
                            ->required(),
                    ]
                    : [])
                ->action(function (Customer $record, array $data, DeleteAction $action): void {
                    if ($record->acquisition_channel === 'website') {
                        $expectedPassword = config('customers.website_delete_password');
                        if (! is_string($expectedPassword) || $expectedPassword === '') {
                            Notification::make()
                                ->title('Chưa cấu hình mật khẩu xóa khách từ Website')
                                ->body('Hãy đặt WEBSITE_CUSTOMER_DELETE_PASSWORD trong tệp môi trường của backend.')
                                ->danger()
                                ->send();
                            $action->halt();
                        }

                        if (! hash_equals($expectedPassword, (string) ($data['website_delete_password'] ?? ''))) {
                            Notification::make()
                                ->title('Mật khẩu xác nhận không đúng')
                                ->danger()
                                ->send();
                            $action->halt();
                        }
                    }

                    if (! $record->delete()) {
                        $action->failure();

                        return;
                    }

                    $action->success();
                })
                ->successRedirectUrl(CustomerResource::getUrl('index')),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [CustomerOrders::class];
    }

    public function getFooterWidgetsColumns(): int
    {
        return 1;
    }

    protected static string $resource = CustomerResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['phone']);

        if ($this->record->acquisition_channel === 'website') {
            unset($data['acquisition_channel']);
        }

        return $data;
    }
}
