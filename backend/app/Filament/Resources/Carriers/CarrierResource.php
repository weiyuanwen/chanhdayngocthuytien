<?php

namespace App\Filament\Resources\Carriers;

use App\Models\Carrier;
use App\Support\AdminPermission;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CarrierResource extends Resource
{
    protected static ?string $slug = 'nha-xe';

    protected static ?string $model = Carrier::class;

    protected static ?string $modelLabel = 'nhà xe';

    protected static ?string $pluralModelLabel = 'nhà xe';

    protected static ?string $navigationLabel = 'Nhà xe';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedTruck;

    protected static string | UnitEnum | null $navigationGroup = 'Vận hành đơn hàng';

    public static function canViewAny(): bool { return AdminPermission::allows(auth()->user(), 'carriers'); }
    public static function canCreate(): bool { return self::canViewAny(); }
    public static function canView($record): bool { return self::canViewAny(); }
    public static function canEdit($record): bool { return self::canViewAny(); }
    public static function canDelete($record): bool { return self::canViewAny(); }
    public static function canDeleteAny(): bool { return self::canViewAny(); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên nhà xe hoặc cách nhận')->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('phone')->label('Số điện thoại liên hệ')->tel()->maxLength(30),
            Textarea::make('notes')->label('Tuyến xe, điểm nhận hoặc ghi chú')->columnSpanFull(),
            Toggle::make('is_active')->label('Cho phép chọn khi lên đơn')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')->columns([
            TextColumn::make('name')->label('Nhà xe')->searchable()->wrap(),
            TextColumn::make('phone')->label('Điện thoại')->searchable()->visibleFrom('md'),
            TextColumn::make('orders_count')->label('Đơn đã giao')->counts(['orders' => fn ($query) => $query->delivered()])->sortable(),
            IconColumn::make('is_active')->label('Đang dùng')->boolean()->visibleFrom('md'),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCarriers::route('/')];
    }
}
