<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StaffMember;
use App\Services\OrderAddresses;
use App\Rules\PhoneNumber;
use App\Support\OrderWorkflow;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Support\RawJs;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('Thông tin đơn hàng')->persistTabInQueryString('tab')->tabs([
                    Tab::make('Khách hàng và địa chỉ')
                        ->columns(['md' => 6])
                        ->schema([
                            TextInput::make('customer_name')->columnSpan(['md' => 2])->label('Tên khách hàng')->required()->maxLength(255),
                            TextInput::make('email')->columnSpan(['md' => 2])->label('Thư điện tử')->email()->maxLength(255),
                            TextInput::make('phone')->columnSpan(['md' => 2])->label('Số điện thoại')->tel()->maxLength(30)
                                ->rule(fn (?Order $record): PhoneNumber => new PhoneNumber($record?->phone))
                                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Customer::normalizePhone($state) : null)
                                ->hintIcon(Heroicon::OutlinedInformationCircle, 'Để trống số điện thoại nếu đây là khách vãng lai.'),
                            Select::make('customer_type')->columnSpan(['md' => 3])->label('Nhóm KH')->options(fn (?Order $record): array => $record?->customer_type === Order::WALK_IN
                                    ? [Order::WALK_IN => Order::CUSTOMER_TYPES[Order::WALK_IN]]
                                    : array_diff_key(Order::CUSTOMER_TYPES, [Order::WALK_IN => true]))
                                ->disabled(fn (?Order $record): bool => $record?->customer_type === Order::WALK_IN)
                                ->default('new')->native(false)
                                ->hintIcon(Heroicon::OutlinedInformationCircle, 'Khách mới/cũ được đối chiếu theo số điện thoại khi lưu. Có thể chọn Đại lý hoặc Cộng tác viên.'),
                            Select::make('channel')->columnSpan(['md' => 3])->label('Nguồn khách')->options(Order::CHANNELS)->native(false)
                                ->disabled(fn (?Order $record): bool => (bool) $record?->submitted_via_order_api),
                            ...array_map(fn (Select $field): Select => $field->columnSpan(['md' => 2]), self::addressFields(salesAreaOnly: true)),
                            Textarea::make('address')->label('Địa chỉ cụ thể')->rows(2)->live(onBlur: true)->columnSpanFull(),
                        ]),

                    Tab::make('Sản phẩm và số tiền')
                        ->schema([
                            Repeater::make('items')->label('Sản phẩm')->relationship()->reorderable(false)
                                ->deletable(fn (Repeater $component): bool => count($component->getState() ?? []) > 1)
                                ->minItems(fn (?Order $record): int => $record && ! $record->items()->exists() ? 0 : 1)
                                ->schema([
                                    Select::make('product_id')->label('Chọn từ danh mục')
                                        ->options(fn (): array => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->map(self::shortProductName(...))->all())
                                        ->required(fn (?OrderItem $record): bool => ! $record || filled($record->product_id))
                                        ->searchable()->preload()->live()
                                        ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                            $product = Product::query()->find($state);
                                            if ($product) {
                                                $set('product_name', $product->name);
                                                $set('unit_price', self::formatMoney($product->price));
                                            }
                                            self::updateSubtotal($get, $set);
                                        }),
                                    Hidden::make('product_name')->dehydrated(false),
                                    TextEntry::make('legacy_product_name')->label('Sản phẩm đã lưu')
                                        ->state(fn (Get $get): string => self::shortProductName((string) $get('product_name')))
                                        ->visible(fn (Get $get): bool => blank($get('product_id')) && filled($get('product_name'))),
                                    TextInput::make('quantity')->label('Số lượng (thùng)')->numeric()->default(1)->minValue(0.01)->step(0.01)->required()
                                        ->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => self::updateSubtotal($get, $set)),
                                    self::money('unit_price', 'Giá bán mỗi thùng')->required()
                                        ->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => self::updateSubtotal($get, $set)),
                                ])->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => self::resolveOrderItem($data))
                                ->mutateRelationshipDataBeforeSaveUsing(fn (array $data, OrderItem $record): array => self::resolveOrderItem($data, $record))
                                ->columns(2)->defaultItems(1)->addActionLabel('Thêm sản phẩm')->columnSpanFull(),
                            self::money('subtotal', 'Thành tiền')->required()
                                ->hintIcon(Heroicon::OutlinedInformationCircle, 'Nhập số tiền chốt trên đơn hoặc sửa số lượng, giá bán rồi tính lại theo các dòng sản phẩm.'),
                            self::money('shipping_fee', 'Cước xe', 2147483647)
                                ->helperText('Nhập cước xe nếu đơn dưới 1 thùng. Khoản này được lưu riêng với thành tiền.'),
                            self::money('deposit', 'Tiền cọc'),
                            TextInput::make('deposit_note')->label('Ghi chú về cọc, giảm giá hoặc phí giao'),
                            Select::make('payment_method')->label('Thanh toán')->options([
                                'cod' => 'Thanh toán khi nhận hàng',
                                'bank_transfer' => 'Chuyển khoản',
                                'cash' => 'Tiền mặt',
                                'other' => 'Khác',
                            ])->default('cash')->native(false),
                        ])->columns(['md' => 3]),

                    Tab::make('Giao hàng và chăm sóc')
                        ->columns(['md' => 6])
                        ->schema([
                            Select::make('delivery_status')->columnSpan(['md' => 2])->label('Tình trạng')
                                ->options(fn (?Order $record): array => OrderWorkflow::deliveryOptions($record?->status))
                                ->default(fn (): ?string => isset(OrderWorkflow::deliveryOptions()['pending_confirmation']) ? 'pending_confirmation' : null)
                                ->required()->native(false),
                            DatePicker::make('delivery_date')->columnSpan(['md' => 2])->label('Ngày giao'),
                            DatePicker::make('closed_date')->columnSpan(['md' => 2])->label('Ngày chốt đơn'),
                            Select::make('staff_member_id')->columnSpan(['md' => 2])->label('Nhân viên lên đơn')
                                ->options(fn (): array => StaffMember::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()->native(false)->placeholder('Chọn nhân viên'),
                            Select::make('carrier_id')->columnSpan(['md' => 2])->label('Nhà xe')
                                ->options(fn (): array => Carrier::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()->native(false)->placeholder('Chọn nhà xe'),
                            Select::make('deliverer_id')->columnSpan(['md' => 2])->label('Người giao')
                                ->options(fn (): array => StaffMember::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()->native(false)->placeholder('Chọn người giao'),
                            TextInput::make('note')->label('Ghi chú')->columnSpan(['md' => 2]),
                            TextEntry::make('status_history')->label('Lịch sử xử lý')->state(fn (?Order $record): array => $record?->statusEvents->map(fn ($event) => ($event->created_at?->format('d/m/Y H:i') ?? '').' — '.
                                    \App\Support\OrderStatuses::label($event->previous_status).' → '.
                                    \App\Support\OrderStatuses::label($event->next_status)
                            )->all() ?? [])->listWithLineBreaks()->columnSpanFull(),
                            DateTimePicker::make('confirmed_at')->label('Đã xác nhận lúc')->disabled()->dehydrated(false),
                        ]),
                ]),
            ]);
    }

    private static function resolveOrderItem(array $data, ?OrderItem $record = null): array
    {
        $productId = $data['product_id'] ?? null;
        if ($record && (string) $productId === (string) $record->product_id) {
            $data['product_name'] = $record->product_name;

            return $data;
        }

        $product = $productId ? Product::query()->where('is_active', true)->find($productId) : null;
        if (! $product) {
            throw ValidationException::withMessages(['data.items' => 'Chọn một sản phẩm đang có trong danh mục.']);
        }

        $data['product_name'] = $product->name;

        return $data;
    }

    private static function money(string $field, string $label, int $max = 999999999999): TextInput
    {
        return TextInput::make($field)->label($label)->default('0')->suffix('₫')->inputMode('numeric')
            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
            ->formatStateUsing(fn ($state): ?string => is_numeric($state) ? self::formatMoney((int) $state) : $state)
            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) use ($max): void {
                if (! preg_match('/^(?:[0-9]{1,12}|[0-9]{1,3}(?:\.[0-9]{3}){1,3})$/D', (string) $value)
                    || self::parseMoney($value) > $max) {
                    $fail('Nhập số tiền nguyên hợp lệ.');
                }
            })
            ->dehydrateStateUsing(fn ($state): ?int => blank($state) ? null : self::parseMoney($state));
    }

    private static function parseMoney(string|int|float $value): int
    {
        return (int) str_replace('.', '', (string) $value);
    }

    private static function formatMoney(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    public static function shortProductName(string $name): string
    {
        return preg_replace('/^(?:giống\s+)?chanh dây\s+/iu', '', $name);
    }

    private static function updateSubtotal(Get $get, Set $set): void
    {
        $items = $get('../../items') ?? [];
        $total = collect($items)->sum(fn (array $item): float => (float) ($item['quantity'] ?? 0) * self::parseMoney($item['unit_price'] ?? 0));
        $set('../../subtotal', self::formatMoney((int) round($total)));
    }

    public static function addressFields(bool $salesAreaOnly = false): array
    {
        return [
            Select::make('province_code')->label('Tỉnh/thành')->placeholder('Chọn tỉnh/thành')
                ->options(fn (?Model $record) => $salesAreaOnly ? OrderAddresses::salesProvinces($record?->province_code) : OrderAddresses::options('province'))
                ->searchable()->live()->afterStateUpdated(function (Set $set): void {
                    $set('district_code', null);
                    $set('ward_code', null);
                })
                ->rule(Rule::exists('address_units', 'code')->where('level', 'province')),
            Select::make('district_code')->label('Quận/huyện')->placeholder(fn (Get $get) => filled($get('province_code')) ? 'Chọn quận/huyện' : 'Chọn tỉnh/thành trước')->searchable()->live()
                ->afterStateUpdated(fn (Set $set) => $set('ward_code', null))
                ->disabled(fn (Get $get) => blank($get('province_code')))->dehydrated()
                ->options(fn (Get $get) => OrderAddresses::options('district', $get('province_code')))
                ->rule(fn (Get $get) => Rule::exists('address_units', 'code')
                    ->where('level', 'district')->where('province_code', $get('province_code'))),
            Select::make('ward_code')->label('Xã/phường')->placeholder(fn (Get $get) => filled($get('district_code')) ? 'Chọn xã/phường' : 'Chọn quận/huyện')->searchable()->live()
                ->disabled(fn (Get $get) => blank($get('district_code')))->dehydrated()
                ->options(fn (Get $get) => OrderAddresses::options('ward', $get('province_code'), $get('district_code')))
                ->rule(fn (Get $get) => Rule::exists('address_units', 'code')
                    ->where('level', 'ward')->where('province_code', $get('province_code'))
                    ->where('district_code', $get('district_code'))),
        ];
    }
}
