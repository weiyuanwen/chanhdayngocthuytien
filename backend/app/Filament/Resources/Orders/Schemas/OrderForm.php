<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\StaffMember;
use App\Models\Carrier;
use App\Models\Product;
use App\Services\OrderAddresses;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Khách hàng và địa chỉ')->columnSpanFull()->columns(2)->schema([
                TextInput::make('customer_name')->label('Tên khách hàng')->required()->maxLength(255),
                TextInput::make('phone')->label('Số điện thoại')->tel()->maxLength(30)->default('')
                    ->dehydrateStateUsing(fn ($state) => $state ?? '')
                    ->helperText('Đơn có cùng số điện thoại sẽ được gom vào hồ sơ khách hàng.'),
                Select::make('customer_type')->label('Loại khách')->options(Order::CUSTOMER_TYPES)
                    ->helperText('Khách mới và khách cũ được xác định theo số điện thoại khi lưu. Có thể chọn Đại lý hoặc Cộng tác viên.'),
                Select::make('channel')->label('Nguồn khách')->options(Order::CHANNELS),
                ...self::addressFields(),
                Textarea::make('address')->label('Địa chỉ cụ thể')->default('')->columnSpanFull()
                    ->dehydrateStateUsing(fn ($state) => $state ?? ''),
            ]),
            Section::make('Sản phẩm và số tiền')->columnSpanFull()->columns(2)->schema([
                Repeater::make('items')->label('Sản phẩm')->relationship()->defaultItems(1)
                    ->columnSpanFull()->columns(2)->reorderable(false)->addActionLabel('Thêm sản phẩm')->schema([
                        Select::make('product_id')->label('Chọn từ danh mục')->searchable()->live()
                            ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if ($product = Product::find($state)) {
                                    $set('product_name', $product->name);
                                    $set('unit_price', $product->price);
                                }
                            }),
                        TextInput::make('product_name')->label('Tên trên đơn')->required()->maxLength(255),
                        TextInput::make('quantity')->label('Số lượng (thùng)')->numeric()->step('0.01')
                            ->minValue(0)->maxValue(999999999)->rule('decimal:0,2')->required(),
                        TextInput::make('unit_price')->label('Giá bán mỗi thùng')->integer()
                            ->minValue(0)->maxValue(999999999999)->suffix('₫')->required(),
                    ]),
                TextInput::make('subtotal')->label('Thành tiền')->integer()->minValue(0)
                    ->maxValue(999999999999)->required()->suffix('₫')
                    ->helperText('Nhập số tiền chốt trên đơn hoặc tính từ các dòng sản phẩm.')
                    ->hintAction(Action::make('calculateSubtotal')->label('Tính từ sản phẩm')
                        ->action(function (Get $get, Set $set): void {
                            $total = collect($get('items') ?? [])->sum(fn (array $item) => (int) round(
                                (float) ($item['quantity'] ?? 0) * (int) ($item['unit_price'] ?? 0)
                            ));
                            $set('subtotal', $total);
                        })),
                TextInput::make('deposit')->label('Tiền cọc')->integer()->minValue(0)->maxValue(999999999999)->suffix('₫'),
                Textarea::make('deposit_note')->label('Ghi chú về cọc, giảm giá hoặc phí giao')->columnSpanFull(),
            ]),
            Section::make('Giao hàng và chăm sóc')->columnSpanFull()->columns(2)->schema([
                Select::make('status')->label('Tình trạng')->options(Order::STATUSES)
                    ->default('pending_confirmation')->required(),
                DatePicker::make('delivery_date')->label('Ngày giao')->displayFormat('d/m/Y')->native(false),
                DatePicker::make('closed_date')->label('Ngày chốt đơn')->displayFormat('d/m/Y')->native(false),
                Select::make('carrier_id')->label('Nhà xe hoặc cách nhận')->searchable()
                    ->options(fn (?Order $record) => Carrier::withTrashed()
                        ->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')
                            ->orWhere('id', $record?->carrier_id))
                        ->orderBy('name')->pluck('name', 'id'))
                    ->helperText('Thêm hoặc cập nhật nhà xe trong mục Chăm sóc khách hàng → Nhà xe.'),
                Select::make('staff_member_id')->label('Nhân viên lên đơn')->searchable()
                    ->options(fn (?Order $record) => StaffMember::withTrashed()
                        ->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')
                            ->orWhere('id', $record?->staff_member_id))
                        ->orderBy('name')->pluck('name', 'id')),
                Textarea::make('note')->label('Ghi chú')->columnSpanFull(),
            ]),
            Section::make('Dữ liệu gốc từ CSV')->columnSpanFull()->collapsible()->collapsed()
                ->visible(fn (?Order $record) => filled($record?->import_values))
                ->schema([
                    View::make('filament.orders.import-values')
                        ->viewData(fn (?Order $record) => ['values' => $record?->import_values ?? []]),
                ]),
        ]);
    }

    public static function addressFields(): array
    {
        return [
            Select::make('province_code')->label('Tỉnh/thành')->options(fn () => OrderAddresses::options('province'))
                ->searchable()->live()->afterStateUpdated(function (Set $set): void {
                    $set('district_code', null);
                    $set('ward_code', null);
                })
                ->rule(Rule::exists('address_units', 'code')->where('level', 'province')),
            Select::make('district_code')->label('Quận/huyện')->searchable()->live()
                ->afterStateUpdated(fn (Set $set) => $set('ward_code', null))
                ->disabled(fn (Get $get) => blank($get('province_code')))->dehydrated()
                ->options(fn (Get $get) => OrderAddresses::options('district', $get('province_code')))
                ->rule(fn (Get $get) => Rule::exists('address_units', 'code')
                    ->where('level', 'district')->where('province_code', $get('province_code'))),
            Select::make('ward_code')->label('Xã/phường')->searchable()
                ->disabled(fn (Get $get) => blank($get('district_code')))->dehydrated()
                ->options(fn (Get $get) => OrderAddresses::options('ward', $get('province_code'), $get('district_code')))
                ->rule(fn (Get $get) => Rule::exists('address_units', 'code')
                    ->where('level', 'ward')->where('province_code', $get('province_code'))
                    ->where('district_code', $get('district_code'))),
        ];
    }
}
