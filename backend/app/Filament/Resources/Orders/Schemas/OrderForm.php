<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Support\OrderWorkflow;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)->schema([
                    TextInput::make('customer_name')
                        ->label('Khách hàng')->disabled(),
                    TextInput::make('phone')
                        ->label('Số điện thoại')
                        ->tel()
                        ->disabled(),
                    TextInput::make('email')->label('Email')->email()->disabled(),
                ]),
                Textarea::make('address')
                    ->label('Địa chỉ giao hàng')->disabled()
                    ->columnSpanFull(),
                Textarea::make('note')
                    ->label('Ghi chú')->disabled()
                    ->columnSpanFull(),
                Select::make('status')->label('Trạng thái')->options(
                    fn (?Order $record): array => OrderWorkflow::options($record?->status ?? 'pending_confirmation')
                )->helperText('Chỉ được chuyển sang bước xử lý kế tiếp. Mỗi lần thay đổi sẽ được ghi lịch sử.')->required(),
                TextEntry::make('order_lines')->label('Chi tiết giống đã đặt')->state(fn (Order $record): array => $record->items->map(fn ($item) => $item->product_name.' — '.$item->quantity.' thùng × '.number_format($item->unit_price, 0, ',', '.').' ₫')->all()
                )->listWithLineBreaks()->columnSpanFull(),
                TextInput::make('subtotal')
                    ->label('Tạm tính (₫)')->disabled(),
                TextInput::make('payment_method')->label('Thanh toán')->disabled(),
                DateTimePicker::make('confirmed_at')->label('Đã xác nhận lúc')->disabled(),
                TextEntry::make('status_history')->label('Lịch sử xử lý')->state(fn (?Order $record): array => $record?->statusEvents->map(fn ($event) => ($event->created_at?->format('d/m/Y H:i') ?? '').' — '.
                        (OrderWorkflow::STATUSES[$event->previous_status] ?? $event->previous_status).' → '.
                        (OrderWorkflow::STATUSES[$event->next_status] ?? $event->next_status)
                )->all() ?? []
                )->listWithLineBreaks()->columnSpanFull(),
            ]);
    }
}
