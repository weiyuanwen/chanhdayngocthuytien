<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Customer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class CustomerOrders extends TableWidget
{
    public Customer $record;

    public function table(Table $table): Table
    {
        return $table->heading('Lịch sử mua hàng')
            ->query($this->record->orders()->getQuery()->with('items'))
            ->defaultSort('id', 'desc')
            ->recordUrl(fn ($record) => OrderResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('id')->label('Mã đơn'),
                TextColumn::make('items.product_name')->label('Sản phẩm')->listWithLineBreaks(),
                TextColumn::make('subtotal')->label('Tạm tính')->numeric()->suffix(' ₫'),
                TextColumn::make('status')->label('Trạng thái')->formatStateUsing(fn (string $state) => match ($state) {
                    'pending_confirmation' => 'Chờ xác nhận',
                    'confirmed' => 'Đã xác nhận',
                    'preparing' => 'Đang chuẩn bị',
                    'shipping' => 'Đang giao hàng',
                    'completed' => 'Đã giao',
                    'returned' => 'Hoàn hàng',
                    'cancelled' => 'Đã hủy',
                    default => 'Chưa xác định',
                }),
                TextColumn::make('created_at')->label('Ngày đặt')->dateTime(),
            ]);
    }
}
