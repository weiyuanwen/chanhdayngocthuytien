<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('items'))
            ->defaultPaginationPageOption(25)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('Mã đơn')->prefix('#')->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $number = ltrim(trim($search), '#');
                        return ctype_digit($number) && strlen($number) <= 18
                            ? $query->whereKey($number) : $query->whereRaw('1 = 0');
                    }),
                TextColumn::make('customer_name')
                    ->label('Khách hàng')
                    ->searchable(),
                TextColumn::make('items')
                    ->label('Sản phẩm')
                    ->getStateUsing(fn (Order $record): string => $record->items->map(fn ($item): string => $item->product_name.' ×'.$item->quantity)->implode(', '))->limit(70)->wrap(),
                TextColumn::make('phone')
                    ->label('Điện thoại')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Trạng thái')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending_confirmation' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị',
                        'shipping' => 'Đang giao', 'completed' => 'Hoàn tất', 'cancelled' => 'Đã hủy', default => $state,
                    })->color(fn (string $state): string => match ($state) {
                        'pending_confirmation' => 'warning', 'cancelled' => 'danger', 'completed' => 'success', default => 'info'
                    }),
                TextColumn::make('subtotal')
                    ->label('Tạm tính')->numeric(decimalPlaces: 0)->suffix(' ₫')
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label('Thanh toán')
                    ->formatStateUsing(fn () => 'COD')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('confirmed_at')
                    ->label('Xác nhận lúc')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filtersTriggerAction(fn (\Filament\Actions\Action $action) => $action->button()->label('Lọc'))
            ->filters([
                SelectFilter::make('status')->label('Trạng thái')->options([
                    'pending_confirmation' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị',
                    'shipping' => 'Đang giao', 'completed' => 'Hoàn tất', 'cancelled' => 'Đã hủy',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
