<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Models\StaffMember;
use App\Models\Carrier;
use App\Services\OrderAddresses;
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
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items', 'shippingCarrier', 'staffMember']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('customer_name')->label('Khách hàng')
                    ->description(fn (Order $record) => $record->phone ?: null)->wrap()
                    ->searchable(['customer_name', 'phone']),
                TextColumn::make('status')->label('Tình trạng')->badge()
                    ->formatStateUsing(fn (string $state) => Order::STATUSES[$state] ?? 'Chưa rõ')
                    ->color(fn (string $state) => match ($state) {
                        'completed' => 'success', 'cancelled', 'returned' => 'danger',
                        'pending_confirmation' => 'warning', default => 'info',
                    }),
                TextColumn::make('subtotal')->label('Thành tiền')->numeric(decimalPlaces: 0)->suffix(' ₫')->sortable(),
                TextColumn::make('delivery_date')->label('Ngày giao')->date('d/m/Y')->sortable()->visibleFrom('md'),
                TextColumn::make('items.product_name')->label('Sản phẩm')->listWithLineBreaks()->visibleFrom('lg'),
                TextColumn::make('channel')->label('Nguồn')->formatStateUsing(fn (string $state) => Order::CHANNELS[$state] ?? 'Khác')->visibleFrom('lg'),
                TextColumn::make('carrier')->label('Nhà xe')->searchable()->visibleFrom('lg')
                    ->state(fn (Order $record) => $record->shippingCarrier?->name ?? $record->carrier),
                TextColumn::make('salesperson')->label('Nhân viên')
                    ->state(fn (Order $record) => $record->staffMember?->name ?? $record->salesperson)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deposit')->label('Tiền cọc')->numeric(decimalPlaces: 0)->suffix(' ₫')->toggleable(isToggledHiddenByDefault: true),
            ])->filters([
                SelectFilter::make('status')->label('Tình trạng')->options(Order::STATUSES),
                SelectFilter::make('channel')->label('Nguồn khách')->options(Order::CHANNELS),
                SelectFilter::make('customer_type')->label('Loại khách')->options(Order::CUSTOMER_TYPES),
                SelectFilter::make('province_code')->label('Tỉnh/thành')->searchable()->options(fn () => OrderAddresses::options('province')),
                SelectFilter::make('district_code')->label('Quận/huyện')->searchable()
                    ->options(fn () => \Illuminate\Support\Facades\DB::table('address_units')->where('level', 'district')
                        ->orderBy('name')->get(['code', 'name', 'province_code'])->mapWithKeys(function ($district) {
                            static $provinces;
                            $provinces ??= OrderAddresses::options('province');

                            return [$district->code => $district->name.' · '.($provinces[$district->province_code] ?? '')];
                        })->all()),
                SelectFilter::make('carrier_id')->label('Nhà xe')->searchable()
                    ->options(fn () => Carrier::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('staff_member_id')->label('Nhân viên')->searchable()
                    ->options(fn () => StaffMember::query()->orderBy('name')->pluck('name', 'id')->all()),
                Filter::make('delivery_period')->label('Khoảng ngày giao')->schema([
                    DatePicker::make('from')->label('Giao từ ngày'),
                    DatePicker::make('until')->label('Giao đến ngày')->afterOrEqual('from'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->where('delivery_date', '>=', $date))
                    ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->where('delivery_date', '<=', $date))),
            ])->recordActions([EditAction::make()]);
    }
}
