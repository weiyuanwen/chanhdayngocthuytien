<?php

namespace App\Filament\Resources\StaffMembers;

use App\Models\StaffMember;
use App\Rules\PhoneNumber;
use App\Support\AdminPermission;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class StaffMemberResource extends Resource
{
    protected static ?string $slug = 'nhan-vien';

    protected static ?string $model = StaffMember::class;

    protected static ?string $modelLabel = 'nhân viên';

    protected static ?string $pluralModelLabel = 'nhân viên';

    protected static ?string $navigationLabel = 'Nhân viên';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedUserGroup;

    protected static string | UnitEnum | null $navigationGroup = 'Vận hành đơn hàng';

    public static function canViewAny(): bool { return AdminPermission::allows(auth()->user(), 'staff-members'); }
    public static function canCreate(): bool { return self::canViewAny(); }
    public static function canView($record): bool { return self::canViewAny(); }
    public static function canEdit($record): bool { return self::canViewAny(); }
    public static function canDelete($record): bool { return self::canViewAny(); }
    public static function canDeleteAny(): bool { return self::canViewAny(); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên nhân viên')->required()->maxLength(255)->unique(ignoreRecord: true)
                ->helperText('Mỗi nhân viên chỉ ghi một tên.')
                ->regex('/^[^,;\/&]+$/u')->validationMessages(['regex' => 'Chỉ ghi một tên, không ghi nhiều người cách nhau bằng dấu phẩy.']),
            TextInput::make('phone')->label('Số điện thoại liên hệ')->tel()->maxLength(30)
                ->rule(fn (?StaffMember $record): PhoneNumber => new PhoneNumber($record?->phone)),
            TextInput::make('email')->label('Thư điện tử')->email()->maxLength(255),
            Toggle::make('is_active')->label('Cho phép chọn khi lên đơn')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')->columns([
            TextColumn::make('name')->label('Nhân viên')->searchable()->wrap(),
            TextColumn::make('phone')->label('Điện thoại')->searchable()->visibleFrom('md'),
            TextColumn::make('orders_count')->label('Đơn đã giao')->counts(['orders' => fn ($query) => $query->delivered()])->sortable(),
            TextColumn::make('deliveries_count')->label('Đơn trực tiếp đi giao')->counts(['deliveries' => fn ($query) => $query->delivered()])->sortable(),
            IconColumn::make('is_active')->label('Đang dùng')->boolean()->visibleFrom('md'),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageStaffMembers::route('/')];
    }
}
