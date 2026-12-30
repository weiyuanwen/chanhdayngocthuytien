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
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        $provinces = null;

        return $table
            ->searchUsing(self::searchOrders(...))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items', 'shippingCarrier', 'staffMember', 'deliverer']))
            ->defaultPaginationPageOption(25)
            ->defaultSort('created_at', 'desc')
            ->columns([
                self::compactColumn(TextColumn::make('note')->label('GHI CHÚ')
                    ->limit(42)->tooltip(fn (Order $record): ?string => $record->note)->placeholder('—'), '14rem'),
                self::compactColumn(TextColumn::make('customer_name')->label('TÊN KHÁCH HÀNG')
                    ->searchable()->limit(24)->tooltip(fn (Order $record): string => $record->customer_name)
                    ->description(function (Order $record): ?HtmlString {
                        if (! filled($record->customer_type)) {
                            return null;
                        }

                        $label = Order::CUSTOMER_TYPES[$record->customer_type] ?? $record->customer_type;
                        [$background, $foreground, $border] = match ($record->customer_type) {
                            'new' => ['#ecfdf5', '#047857', '#a7f3d0'],
                            'returning' => ['#eff6ff', '#1d4ed8', '#bfdbfe'],
                            'dealer', 'partner' => ['#f5f3ff', '#6d28d9', '#ddd6fe'],
                            default => ['#f3f4f6', '#4b5563', '#d1d5db'],
                        };

                        return new HtmlString('<span style="display:inline-flex;align-items:center;border:1px solid '.$border.';border-radius:9999px;background:'.$background.';padding:2px 8px;color:'.$foreground.';font-size:.6875rem;font-weight:600;line-height:1.25">'.e($label).'</span>');
                    }), '12rem'),
                self::compactColumn(TextColumn::make('status')->label('TÌNH TRẠNG')->badge()
                    ->formatStateUsing(fn (string $state): string => OrderWorkflow::DELIVERY_STATUSES[OrderWorkflow::deliveryStatus($state)])
                    ->color(fn (string $state): string => match ($state) {
                        'pending_confirmation' => 'warning',
                        'cancelled', 'customer_cancelled' => 'danger',
                        'returned' => 'danger',
                        'completed' => 'success',
                        default => 'info',
                    })),
                self::compactColumn(TextColumn::make('delivery_date')->label('NGÀY GIAO')->date('d/m/Y')->sortable()),
                self::compactColumn(TextColumn::make('varieties')->label('LOẠI GIỐNG')
                    ->state(fn (Order $record): string => $record->items->pluck('product_name')->map(OrderForm::shortProductName(...))->implode(' · '))
                    ->limit(36)->tooltip(fn (Order $record): string => $record->items->pluck('product_name')->map(OrderForm::shortProductName(...))->implode(' · ')), '14rem'),
                self::compactColumn(TextColumn::make('quantities')->label('SỐ LƯỢNG')
                    ->state(fn (Order $record): string => $record->items->map(
                        fn ($item): string => rtrim(rtrim(number_format((float) $item->quantity, 2, ',', ''), '0'), ','),
                    )->implode(' · '))->tooltip(fn (Order $record): string => $record->items->map(
                        fn ($item): string => rtrim(rtrim(number_format((float) $item->quantity, 2, ',', ''), '0'), ','),
                    )->implode(' · ')), '8rem'),
                self::compactColumn(TextColumn::make('address')->label('ĐỊA CHỈ')
                    ->state(function (Order $record) use (&$provinces): string {
                        $provinces ??= OrderAddresses::options('province');
                        $province = $provinces[$record->province_code] ?? $record->province_code;

                        return collect([$record->address, $province])->filter(fn ($value): bool => filled($value))->implode(', ');
                    })
                    ->limit(56)
                    ->tooltip(fn (Order $record): ?string => collect([$record->address, OrderAddresses::options('province')[$record->province_code] ?? $record->province_code])
                        ->filter(fn ($value): bool => filled($value))->implode(', '))
                    ->copyable(fn (?string $state): bool => filled($state))
                    ->copyableState(fn (?string $state): ?string => $state)
                    ->copyMessage('Đã sao chép địa chỉ và tỉnh'), '18rem'),
                self::compactColumn(TextColumn::make('phone')->label('SĐT')->searchable()
                    ->copyable(fn (?string $state): bool => filled($state))
                    ->copyMessage('Đã sao chép số điện thoại')),
                self::compactColumn(TextColumn::make('unit_prices')->label('GIÁ BÁN/THÙNG')
                    ->state(fn (Order $record): string => $record->items->map(
                        fn ($item): string => number_format((int) $item->unit_price, 0, ',', '.').' ₫',
                    )->implode(' · '))->tooltip(fn (Order $record): string => $record->items->map(
                        fn ($item): string => number_format((int) $item->unit_price, 0, ',', '.').' ₫',
                    )->implode(' · ')), '12rem'),
                self::compactColumn(TextColumn::make('subtotal')->label('THÀNH TIỀN')->numeric(decimalPlaces: 0, locale: 'vi')->suffix(' ₫')->sortable()),
                self::compactColumn(TextColumn::make('shipping_fee')->label('CƯỚC XE')->numeric(decimalPlaces: 0, locale: 'vi')
                    ->suffix(' ₫')->sortable()),
                self::compactColumn(TextColumn::make('deposit')->label('TIỀN CỌC')->numeric(decimalPlaces: 0, locale: 'vi')->suffix(' ₫')),
                self::compactColumn(TextColumn::make('carrier')->label('NHÀ XE')
                    ->state(fn (Order $record): ?string => $record->shippingCarrier?->name ?? $record->carrier)),
                self::compactColumn(TextColumn::make('deliverer.name')->label('NGƯỜI GIAO')->placeholder('—')),
                self::compactColumn(TextColumn::make('salesperson')->label('NHÂN VIÊN LÊN ĐƠN')->toggleable(isToggledHiddenByDefault: true)
                    ->state(fn (Order $record): ?string => $record->staffMember?->name ?? $record->salesperson)),
                self::compactColumn(TextColumn::make('closed_date')->label('NGÀY CHỐT ĐƠN')->toggleable(isToggledHiddenByDefault: true)->date('d/m/Y')->sortable()),
                self::compactColumn(TextColumn::make('channel')->label('NGUỒN')->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn (string $state): string => Order::CHANNELS[$state] ?? $state)),
                self::compactColumn(TextColumn::make('id')->label('Mã đơn')->prefix('#')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)),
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

    private static function compactColumn(TextColumn $column, ?string $maxWidth = null): TextColumn
    {
        // Disabled compact cell padding: 'padding: .25rem .55rem;'
        $cellStyle = 'vertical-align: middle;';

        if ($maxWidth !== null) {
            $cellStyle .= " max-width: {$maxWidth}; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;";
        }

        return $column
            ->size(TextSize::ExtraSmall)
            ->extraCellAttributes(['style' => $cellStyle])
            ->extraHeaderAttributes(['style' => 'padding: .55rem; font-size: .6875rem; white-space: nowrap;']);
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
                ->orWhereHas('deliverer', fn (Builder $staff) => $staff->whereLike('name', $pattern))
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
