<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderAddresses;
use App\Support\OrderStatuses;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        $provinces = null;

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items', 'shippingCarrier', 'staffMember']))
            ->defaultPaginationPageOption(25)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('note')->label('GHI CHÚ')->limit(60)->wrap()->placeholder('—'),
                TextColumn::make('customer_name')->label('TÊN KHÁCH HÀNG')->searchable(),
                TextColumn::make('status')->label('TÌNH TRẠNG')->badge()
                    ->formatStateUsing(fn (string $state): string => OrderStatuses::label($state))
                    ->color(fn (string $state): string => match ($state) {
                        'pending_confirmation' => 'warning',
                        'cancelled', 'customer_cancelled' => 'gray',
                        'returned' => 'danger',
                        'completed' => 'success',
                        default => 'info',
                    }),
                TextColumn::make('delivery_date')->label('NGÀY GIAO')->date('d/m/Y')->sortable(),
                TextColumn::make('varieties')->label('LOẠI GIỐNG')
                    ->state(fn (Order $record): array => $record->items->pluck('product_name')->all())
                    ->listWithLineBreaks(),
                TextColumn::make('quantities')->label('SỐ LƯỢNG')
                    ->state(fn (Order $record): array => $record->items->map(
                        fn ($item): string => rtrim(rtrim(number_format((float) $item->quantity, 2, ',', ''), '0'), ','),
                    )->all())->listWithLineBreaks(),
                TextColumn::make('address')->label('ĐỊA CHỈ')->limit(80)->wrap(),
                TextColumn::make('province_code')->label('TỈNH')
                    ->formatStateUsing(function (string $state) use (&$provinces): string {
                        $provinces ??= OrderAddresses::options('province');

                        return $provinces[$state] ?? $state;
                    }),
                TextColumn::make('phone')->label('SĐT')->searchable(),
                TextColumn::make('unit_prices')->label('GIÁ BÁN/THÙNG')
                    ->state(fn (Order $record): array => $record->items->map(
                        fn ($item): string => number_format((int) $item->unit_price, 0, ',', '.').' ₫',
                    )->all())->listWithLineBreaks(),
                TextColumn::make('subtotal')->label('THÀNH TIỀN')->numeric(decimalPlaces: 0, locale: 'vi')->suffix(' ₫')->sortable(),
                TextColumn::make('deposit')->label('TIỀN CỌC')->numeric(decimalPlaces: 0, locale: 'vi')->suffix(' ₫'),
                TextColumn::make('carrier')->label('NHÀ XE')
                    ->state(fn (Order $record): ?string => $record->shippingCarrier?->name ?? $record->carrier),
                TextColumn::make('customer_type')->label('KHÁCH MỚI/ KHÁCH CŨ')
                    ->formatStateUsing(fn (string $state): string => Order::CUSTOMER_TYPES[$state] ?? $state),
                TextColumn::make('salesperson')->label('NHÂN VIÊN LÊN ĐƠN')
                    ->state(fn (Order $record): ?string => $record->staffMember?->name ?? $record->salesperson),
                TextColumn::make('closed_date')->label('NGÀY CHỐT ĐƠN')->date('d/m/Y')->sortable(),
                TextColumn::make('channel')->label('NGUỒN')
                    ->formatStateUsing(fn (string $state): string => Order::CHANNELS[$state] ?? $state),
                TextColumn::make('id')->label('Mã đơn')->prefix('#')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $number = ltrim(trim($search), '#');

                        return ctype_digit($number) && strlen($number) <= 18
                            ? $query->whereKey($number) : $query->whereRaw('1 = 0');
                    }),
            ])
            ->filtersTriggerAction(fn (\Filament\Actions\Action $action) => $action->button()->label('Lọc'))
            ->filters([
                Filter::make('delivery_date')->label('Ngày giao')->schema([
                    DatePicker::make('from')->label('Giao từ ngày')->beforeOrEqual('until'),
                    DatePicker::make('until')->label('Giao đến ngày')->afterOrEqual('from'),
                ])->query(fn (Builder $query, array $data): Builder => $query
                    ->when(filled($data['from'] ?? null), fn (Builder $query) => $query->where('delivery_date', '>=', $data['from']))
                    ->when(filled($data['until'] ?? null), fn (Builder $query) => $query->where('delivery_date', '<=', $data['until']))),
                SelectFilter::make('status')->label('Trạng thái')->options(fn (): array => OrderStatuses::options()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->authorize(fn (): bool => OrderResource::canDeleteAny())
                    ->label('Xóa tạm các đơn đã chọn')
                    ->modalHeading('Xóa tạm các đơn đã chọn')
                    ->modalDescription('Các đơn đã chọn sẽ được ẩn khỏi danh sách.')
                    ->modalSubmitActionLabel('Xóa tạm')
                    ->successNotificationTitle('Đã xóa tạm các đơn đã chọn')
                    ->deselectRecordsAfterCompletion(),
            ]);
    }
}
