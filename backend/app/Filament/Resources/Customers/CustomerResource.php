<?php

namespace App\Filament\Resources\Customers;

use App\Models\Customer;
use App\Models\Order;
use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Rules\PhoneNumber;
use App\Support\AdminPermission;
use App\Support\CustomerDeletion;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Illuminate\Database\Eloquent\Collection;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends Resource
{
    protected static ?string $slug = 'khach-hang';

    protected static ?string $model = Customer::class;

    protected static ?string $modelLabel = 'khách hàng';

    protected static ?string $pluralModelLabel = 'khách hàng';

    protected static ?string $navigationLabel = 'Khách hàng';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Khách hàng';

    public static function canViewAny(): bool { return AdminPermission::allows(auth()->user(), 'customers'); }
    public static function canCreate(): bool { return self::canViewAny(); }
    public static function canView($record): bool { return self::canViewAny(); }
    public static function canEdit($record): bool { return self::canViewAny(); }
    public static function canDelete($record): bool { return self::canViewAny() && CustomerDeletion::allowed(); }
    public static function canDeleteAny(): bool { return self::canViewAny() && CustomerDeletion::allowed(); }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->orderByRaw('CASE WHEN acquisition_channel = ? THEN 0 ELSE 1 END', ['website'])
            ->orderByDesc('created_at');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Họ tên')->required()->maxLength(255),
            TextInput::make('phone')->label('Điện thoại')->tel()->required()
                ->helperText(fn (?Customer $record): ?string => $record ? 'Số điện thoại được dùng để nhận diện khách hàng nên không thể thay đổi.' : null)
                ->disabled(fn (?Customer $record): bool => $record !== null)
                ->dehydrated(fn (?Customer $record): bool => $record === null)
                ->mutateStateForValidationUsing(fn ($state) => Customer::normalizePhone($state))
                ->rule(fn (?Customer $record): PhoneNumber => new PhoneNumber($record?->phone))->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn ($state) => Customer::normalizePhone($state)),
            TextInput::make('email')->label('Thư điện tử')->email()->maxLength(255),
            Textarea::make('address')->label('Địa chỉ'),
            Select::make('customer_type')->label('Nhóm khách hàng')->options(fn (?Customer $record): array => $record?->customer_type === Order::WALK_IN
                ? [Order::WALK_IN => Order::CUSTOMER_TYPES[Order::WALK_IN]]
                : array_diff_key(Order::CUSTOMER_TYPES, [Order::WALK_IN => true]))
                ->disabled(fn (?Customer $record): bool => $record?->customer_type === Order::WALK_IN),
            Select::make('acquisition_channel')->label('Nguồn khách')->options(Order::CHANNELS)
                ->helperText(fn (?Customer $record): ?string => $record?->acquisition_channel === 'website'
                    ? 'Nguồn Website được giữ cố định theo dữ liệu khách gửi từ website.'
                    : null)
                ->disabled(fn (?Customer $record): bool => $record?->acquisition_channel === 'website')
                ->dehydrated(fn (?Customer $record): bool => $record?->acquisition_channel !== 'website'),
            ...OrderForm::addressFields(),
            Select::make('favorites')->label('Sản phẩm yêu thích')->multiple()
                ->relationship('favorites', 'name')->searchable()->columnSpanFull(),
            Repeater::make('calls')->label('Lịch sử gọi')->relationship()->reorderable(false)
                ->schema([
                    DateTimePicker::make('called_at')->label('Thời điểm')->default(now())->required(),
                    TextInput::make('outcome')->label('Kết quả')->required()->maxLength(255),
                    Textarea::make('notes')->label('Ghi chú')->columnSpanFull(),
                ])->defaultItems(0)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Họ tên')->searchable(),
            TextColumn::make('phone')->label('Điện thoại')->searchable(),
            TextColumn::make('email')->label('Thư điện tử')->searchable(),
            TextColumn::make('customer_type')->label('Nhóm khách')
                ->formatStateUsing(fn (string $state) => Order::CUSTOMER_TYPES[$state] ?? 'Chưa phân loại'),
            TextColumn::make('acquisition_channel')->label('Nguồn')
                ->formatStateUsing(fn (string $state) => Order::CHANNELS[$state] ?? 'Khác')->visibleFrom('lg'),
            TextColumn::make('orders_count')->label('Đơn đã giao')->counts(['orders' => fn ($query) => $query->delivered()])->sortable(),
            TextColumn::make('orders_min_delivery_date')->label('Lần giao đầu tiên')->date('d/m/Y')
                ->min(['orders' => fn ($query) => $query->delivered()], 'delivery_date')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('orders_max_delivery_date')->label('Lần giao gần nhất')->date('d/m/Y')
                ->max(['orders' => fn ($query) => $query->delivered()], 'delivery_date')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('orders_sum_subtotal')->label('Tổng mua đã giao')
                ->sum(['orders' => fn ($query) => $query->delivered()], 'subtotal')
                ->numeric(decimalPlaces: 0)->suffix(' ₫')->sortable()->visibleFrom('md'),
        ])->filters([
            SelectFilter::make('customer_type')->label('Nhóm khách')->options(Order::CUSTOMER_TYPES),
            Filter::make('repeat_buyers')->label('Đã mua từ hai đơn')
                ->query(fn ($query) => $query->whereHas('orders', fn ($orders) => $orders->delivered(), '>=', 2)),
            SelectFilter::make('acquisition_channel')->label('Nguồn khách')->options(Order::CHANNELS),
        ])->recordActions([
            EditAction::make(),
            Action::make('hide')->label('Ẩn khách hàng')->icon('heroicon-o-trash')->color('danger')
                ->visible(fn () => self::canDeleteAny())->requiresConfirmation()
                ->modalDescription('Hồ sơ sẽ được ẩn khỏi danh sách.')
                ->action(function (Customer $record): void {
                    abort_unless(self::canDelete($record), 403);
                    $record->delete();
                })->successNotificationTitle('Đã ẩn khách hàng'),
        ])->toolbarActions([
            BulkAction::make('hideSelected')->label('Ẩn các khách đã chọn')->icon('heroicon-o-trash')->color('danger')
                ->visible(fn () => self::canDeleteAny())->requiresConfirmation()
                ->modalDescription('Các hồ sơ đã chọn sẽ được ẩn khỏi danh sách.')
                ->action(function (Collection $records): void {
                    abort_unless(self::canDeleteAny(), 403);
                    foreach ($records as $record) {
                        abort_unless(self::canDelete($record), 403);
                        $record->delete();
                    }
                })->deselectRecordsAfterCompletion()->successNotificationTitle('Đã ẩn các khách hàng đã chọn'),
        ])->selectable(fn () => self::canDeleteAny());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
