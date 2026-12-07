<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderAddresses;
use App\Support\OrderStatuses;
use App\Support\OrderWorkflow;
use App\Filament\Resources\Orders\Schemas\OrderForm;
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
            ->searchUsing(self::searchOrders(...))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items', 'shippingCarrier', 'staffMember']))
            ->defaultPaginationPageOption(25)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('note')->label('GHI CHÚ')->limit(60)->wrap()->placeholder('—'),
                TextColumn::make('customer_name')->label('TÊN KHÁCH HÀNG')->searchable(),
                TextColumn::make('status')->label('TÌNH TRẠNG')->badge()
                    ->formatStateUsing(fn (string $state): string => OrderWorkflow::DELIVERY_STATUSES[OrderWorkflow::deliveryStatus($state)])
                    ->color(fn (string $state): string => match ($state) {
                        'pending_confirmation' => 'warning',
                        'cancelled', 'customer_cancelled' => 'gray',
                        'returned' => 'danger',
                        'completed' => 'success',
                        default => 'info',
                    }),
                TextColumn::make('delivery_date')->label('NGÀY GIAO')->date('d/m/Y')->sortable(),
                TextColumn::make('varieties')->label('LOẠI GIỐNG')
                    ->state(fn (Order $record): array => $record->items->pluck('product_name')->map(OrderForm::shortProductName(...))->all())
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
                TextColumn::make('shipping_fee')->label('CƯỚC XE')->numeric(decimalPlaces: 0, locale: 'vi')
                    ->suffix(' ₫')->sortable(),
                TextColumn::make('deposit')->label('TIỀN CỌC')->numeric(decimalPlaces: 0, locale: 'vi')->suffix(' ₫'),
                TextColumn::make('carrier')->label('NHÀ XE')
                    ->state(fn (Order $record): ?string => $record->shippingCarrier?->name ?? $record->carrier),
                TextColumn::make('customer_type')->label('NHÓM KH')
                    ->formatStateUsing(fn (string $state): string => Order::CUSTOMER_TYPES[$state] ?? $state),
                TextColumn::make('salesperson')->label('NHÂN VIÊN LÊN ĐƠN')->toggleable(isToggledHiddenByDefault: true)
                    ->state(fn (Order $record): ?string => $record->staffMember?->name ?? $record->salesperson),
                TextColumn::make('closed_date')->label('NGÀY CHỐT ĐƠN')->toggleable(isToggledHiddenByDefault: true)->date('d/m/Y')->sortable(),
                TextColumn::make('channel')->label('NGUỒN')->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn (string $state): string => Order::CHANNELS[$state] ?? $state),
                TextColumn::make('id')->label('Mã đơn')->prefix('#')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filtersTriggerAction(fn (\Filament\Actions\Action $action) => $action->button()->label('Lọc'))
            ->filters([
                Filter::make('delivery_date')->label('Ngày giao')->schema([
                    DatePicker::make('from')->label('Giao từ ngày')->beforeOrEqual('until'),
                    DatePicker::make('until')->label('Giao đến ngày')->afterOrEqual('from'),
                ])->query(fn (Builder $query, array $data): Builder => $query
                    ->when(filled($data['from'] ?? null), fn (Builder $query) => $query->where('delivery_date', '>=', $data['from']))
                    ->when(filled($data['until'] ?? null), fn (Builder $query) => $query->where('delivery_date', '<=', $data['until']))),
                SelectFilter::make('status')->label('Trạng thái')->options(OrderWorkflow::DELIVERY_STATUSES)
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'pending_confirmation' => $query->whereNotIn('status', ['completed', 'cancelled', 'customer_cancelled', 'returned']),
                        'cancelled' => $query->whereIn('status', ['cancelled', 'customer_cancelled']),
                        'completed', 'returned' => $query->where('status', $data['value']),
                        default => $query,
                    }),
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
    private static function searchOrders(Builder $query, string $search): Builder
    {
        $search = trim($search);
        $pattern = '%'.$search.'%';
        $query->where(function (Builder $matches) use ($search, $pattern): void {
            foreach (['note', 'customer_name', 'address', 'phone', 'carrier', 'salesperson', 'status', 'channel', 'customer_type', 'delivery_date', 'closed_date'] as $field) {
                $matches->orWhereLike($field, $pattern);
            }

            foreach ([
                'status' => OrderStatuses::options(),
                'channel' => Order::CHANNELS,
                'customer_type' => Order::CUSTOMER_TYPES,
                'province_code' => OrderAddresses::options('province'),
            ] as $field => $labels) {
                $codes = array_keys(array_filter($labels, fn (string $label): bool => mb_stripos($label, $search) !== false));
                $matches->orWhereIn($field, $codes);
            }

            $matches->orWhereHas('shippingCarrier', fn (Builder $carrier) => $carrier->whereLike('name', $pattern))
                ->orWhereHas('staffMember', fn (Builder $staff) => $staff->whereLike('name', $pattern))
                ->orWhereHas('items', fn (Builder $items) => $items->whereLike('product_name', $pattern));

            if (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})$~D', $search, $parts)
                && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
                $date = sprintf('%04d-%02d-%02d', $parts[3], $parts[2], $parts[1]);
                $matches->orWhere('delivery_date', $date)->orWhere('closed_date', $date);
            }

            $number = str_replace(['.', ' ', '₫'], '', ltrim($search, '#'));
            if (ctype_digit($number) && strlen($number) <= 18) {
                foreach (['id', 'subtotal', 'deposit', 'shipping_fee'] as $field) {
                    $matches->orWhere($field, $number);
                }
                $matches->orWhereHas('items', fn (Builder $items) => $items->where('unit_price', $number));
            }

            $quantity = str_replace(',', '.', $search);
            if (preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $quantity)) {
                $matches->orWhereHas('items', fn (Builder $items) => $items->where('quantity', $quantity));
            }
        });

        return $query;
    }

}
