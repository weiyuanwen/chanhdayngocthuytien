<?php

namespace App\Filament\Resources\Accounts;

use App\Models\User;
use App\Support\AdminPermission;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AccountResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $slug = 'tai-khoan';
    protected static ?string $modelLabel = 'tài khoản';
    protected static ?string $navigationLabel = 'Tài khoản';
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;
    protected static string|\UnitEnum|null $navigationGroup = 'Cài đặt chung';

    public static function canViewAny(): bool
    {
        return AdminPermission::allows(auth()->user(), 'website-settings');
    }

    public static function canCreate(): bool { return self::canViewAny(); }
    public static function canView(Model $record): bool { return self::canViewAny(); }
    public static function canEdit(Model $record): bool { return self::canViewAny() && ! $record->is(auth()->user()); }
    public static function canDelete(Model $record): bool { return self::canEdit($record); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Họ tên')->required()->maxLength(255),
            TextInput::make('email')->label('Email công ty')->email()->required()->maxLength(255)
                ->rule('ends_with:@chanhdayngocthuytien.vn')->unique(ignoreRecord: true),
            Select::make('role')->label('Vai trò')->options(AdminPermission::ROLES)->required(),
            TextInput::make('password')->label('Mật khẩu')->password()->autocomplete('new-password')
                ->minLength(12)->maxLength(72)->required(fn (string $operation): bool => $operation === 'create')
                ->helperText('Ít nhất 12 ký tự. Khi sửa, để trống nếu giữ mật khẩu cũ.')
                ->dehydrated(fn (?string $state): bool => filled($state)),
        ]);
    }

    public static function saveAccount(User $record, array $data): User
    {
        return DB::transaction(function () use ($record, $data): User {
            abort_unless($record->exists ? self::canEdit($record) : self::canCreate(), 403);
            abort_unless(array_key_exists($data['role'], AdminPermission::ROLES), 422);
            $record->fill(array_diff_key($data, ['role' => true]));
            $record->forceFill([
                'is_admin' => $data['role'] === 'admin',
                'admin_role' => $data['role'] === 'admin' ? null : $data['role'],
            ])->save();

            return $record;
        });
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')->columns([
            TextColumn::make('name')->label('Họ tên')->searchable(),
            TextColumn::make('email')->label('Email')->searchable()->wrap(),
            TextColumn::make('role')->label('Vai trò')->badge()
                ->state(fn (User $record): string => AdminPermission::ROLES[AdminPermission::role($record)] ?? 'Chưa phân quyền'),
        ])->recordActions([
            EditAction::make()
                ->mutateRecordDataUsing(fn (array $data, User $record): array => $data + ['role' => AdminPermission::role($record)])
                ->using(fn (User $record, array $data): User => self::saveAccount($record, $data)),
            DeleteAction::make()->label('Vô hiệu hóa')
                ->modalHeading('Vô hiệu hóa tài khoản')
                ->modalDescription('Tài khoản sẽ mất quyền đăng nhập. Nhật ký thao tác vẫn được giữ.')
                ->requiresConfirmation(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAccounts::route('/')];
    }
}
