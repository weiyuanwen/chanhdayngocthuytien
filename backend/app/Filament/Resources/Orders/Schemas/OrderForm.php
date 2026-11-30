<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Carrier;
use App\Models\Order;
use App\Models\Product;
use App\Models\StaffMember;
use App\Services\OrderAddresses;
use App\Support\OrderWorkflow;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Khách hàng và địa chỉ')
                    ->description('Thông tin liên hệ và địa chỉ giao hàng của khách.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('customer_name')->label('Tên khách hàng')->required()->maxLength(255),
                        TextInput::make('phone')->label('Số điện thoại')->tel()->required()->maxLength(30)
                            ->helperText('Đơn có cùng số điện thoại sẽ được gom vào hồ sơ khách hàng.'),
                        TextInput::make('email')->label('Email')->email()->maxLength(255),
                        Select::make('customer_type')->label('Loại khách')->options(Order::CUSTOMER_TYPES)
                            ->default('new')->native(false)
                            ->helperText('Khách mới/cũ được đối chiếu theo số điện thoại khi lưu. Có thể chọn Đại lý hoặc Cộng tác viên.'),
                        Select::make('channel')->label('Nguồn khách')->options(Order::CHANNELS)->native(false)
                            ->disabled(fn (?Order $record): bool => (bool) $record?->submitted_via_order_api),
                        Select::make('province_code')->label('Tỉnh/thành')->options(fn (): array => OrderAddresses::options('province'))
                            ->searchable()->live()->afterStateUpdated(function (Set $set): void {
                                $set('district_code', null);
                                $set('ward_code', null);
                            }),
                        Select::make('district_code')->label('Quận/huyện')
                            ->options(fn (Get $get): array => OrderAddresses::options('district', $get('province_code')))
                            ->searchable()->live()->disabled(fn (Get $get): bool => blank($get('province_code')))
                            ->afterStateUpdated(fn (Set $set) => $set('ward_code', null)),
                        Select::make('ward_code')->label('Xã/phường')
                            ->options(fn (Get $get): array => OrderAddresses::options('ward', null, $get('district_code')))
                            ->searchable()->disabled(fn (Get $get): bool => blank($get('district_code'))),
                        Textarea::make('address')->label('Địa chỉ cụ thể')->rows(2)->columnSpanFull(),
                    ]),

                Section::make('Sản phẩm và số tiền')
                    ->description('Chọn giống, nhập số thùng và giá bán để theo dõi từng mặt hàng trong đơn.')
                    ->schema([
                        Repeater::make('items')->label('Sản phẩm')->relationship()->reorderable(false)
                            ->schema([
                                Select::make('product_id')->label('Chọn từ danh mục')
                                    ->options(fn (): array => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()->preload()->live()
                                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                        $product = Product::query()->find($state);
                                        if ($product) {
                                            $set('product_name', $product->name);
                                            $set('unit_price', $product->price);
                                        }
                                        self::updateSubtotal($get, $set);
                                    }),
                                TextInput::make('product_name')->label('Tên trên đơn')->required()->maxLength(255),
                                TextInput::make('quantity')->label('Số lượng (thùng)')->numeric()->minValue(0.01)->step(0.01)->required()
                                    ->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => self::updateSubtotal($get, $set)),
                                TextInput::make('unit_price')->label('Giá bán mỗi thùng')->numeric()->minValue(0)->suffix('₫')->required()
                                    ->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => self::updateSubtotal($get, $set)),
                            ])->columns(2)->defaultItems(0)->addActionLabel('Thêm sản phẩm')->columnSpanFull(),
                        TextInput::make('subtotal')->label('Thành tiền')->numeric()->minValue(0)->suffix('₫')->required()
                            ->helperText(new HtmlString('Nhập số tiền chốt trên đơn hoặc sửa số lượng, giá bán rồi tính lại theo các dòng sản phẩm.')),
                        TextInput::make('deposit')->label('Tiền cọc')->numeric()->minValue(0)->suffix('₫'),
                        Textarea::make('deposit_note')->label('Ghi chú về cọc, giảm giá hoặc phí giao')->rows(2)->columnSpanFull(),
                        Select::make('payment_method')->label('Thanh toán')->options([
                            'cod' => 'Thanh toán khi nhận hàng',
                            'bank_transfer' => 'Chuyển khoản',
                            'cash' => 'Tiền mặt',
                            'other' => 'Khác',
                        ])->native(false),
                    ])->columns(2),

                Section::make('Giao hàng và chăm sóc')
                    ->columns(2)
                    ->schema([
                        Select::make('status')->label('Tình trạng')->options(
                            fn (?Order $record): array => OrderWorkflow::options($record?->status ?? 'pending_confirmation')
                        )->default('pending_confirmation')
                            ->helperText('Chỉ được chuyển sang bước xử lý kế tiếp. Mỗi lần thay đổi sẽ được ghi lịch sử.')
                            ->required()->native(false),
                        DatePicker::make('delivery_date')->label('Ngày giao'),
                        DatePicker::make('closed_date')->label('Ngày chốt đơn'),
                        Select::make('carrier_id')->label('Nhà xe hoặc cách nhận')
                            ->options(fn (): array => Carrier::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()->native(false)->placeholder('Chọn nhà xe'),
                        Select::make('staff_member_id')->label('Nhân viên lên đơn')
                            ->options(fn (): array => StaffMember::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()->native(false)->placeholder('Chọn nhân viên'),
                        Textarea::make('note')->label('Ghi chú')->rows(3)->columnSpanFull(),
                        TextEntry::make('status_history')->label('Lịch sử xử lý')->state(fn (?Order $record): array => $record?->statusEvents->map(fn ($event) => ($event->created_at?->format('d/m/Y H:i') ?? '').' — '.
                                (OrderWorkflow::STATUSES[$event->previous_status] ?? $event->previous_status).' → '.
                                (OrderWorkflow::STATUSES[$event->next_status] ?? $event->next_status)
                        )->all() ?? [])->listWithLineBreaks()->columnSpanFull(),
                        DateTimePicker::make('confirmed_at')->label('Đã xác nhận lúc')->disabled()->dehydrated(false),
                    ]),

                Section::make('Thông tin nhập từ bảng cũ')
                    ->collapsed()
                    ->schema([
                        TextEntry::make('import_values')->label('Dữ liệu gốc')->state(fn (?Order $record): string => collect($record?->import_values ?? [])
                            ->map(fn ($value, $key) => $key.': '.$value)->implode("\n"))->columnSpanFull(),
                    ]),
            ]);
    }

    private static function updateSubtotal(Get $get, Set $set): void
    {
        $items = $get('../../items') ?? [];
        $total = collect($items)->sum(fn (array $item): float => (float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0));
        $set('../../subtotal', (int) round($total));
    }
}
