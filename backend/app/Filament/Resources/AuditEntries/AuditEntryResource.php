<?php

namespace App\Filament\Resources\AuditEntries;

use App\Models\AdminAuditEntry;
use App\Support\AdminPermission;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuditEntryResource extends Resource
{
    protected static ?string $model = AdminAuditEntry::class;
    protected static ?string $slug = 'nhat-ky-thao-tac';
    protected static ?string $modelLabel = 'nhật ký thao tác';
    protected static ?string $navigationLabel = 'Nhật ký thao tác';
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;
    protected static string|\UnitEnum|null $navigationGroup = 'Cài đặt chung';

    private const ACTIONS = [
        'created' => 'Tạo mới', 'updated' => 'Cập nhật', 'deleted' => 'Xóa hoặc vô hiệu hóa',
        'restored' => 'Khôi phục', 'login' => 'Đăng nhập', 'logout' => 'Đăng xuất',
    ];

    public static function canViewAny(): bool
    {
        return AdminPermission::allows(auth()->user(), 'website-settings');
    }

    public static function canCreate(): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('created_at')->label('Thời điểm')->dateTime('d/m/Y H:i:s')->sortable(),
            TextColumn::make('actor_name')->label('Người thực hiện')->searchable()->description(fn (AdminAuditEntry $record): string => 'Mã tài khoản '.$record->actor_id),
            TextColumn::make('action')->label('Thao tác')->badge()->formatStateUsing(fn (string $state): string => self::ACTIONS[$state] ?? $state),
            TextColumn::make('subject_type')->label('Đối tượng')->searchable()->description(fn (AdminAuditEntry $record): ?string => $record->subject_key),
        ])->recordActions([
            Action::make('details')->label('Xem thay đổi')->icon(Heroicon::OutlinedEye)
                ->modalHeading('Chi tiết thao tác')
                ->modalContent(fn (AdminAuditEntry $record) => view('filament.audit-entry', ['entry' => $record]))
                ->modalSubmitAction(false)->modalCancelActionLabel('Đóng'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditEntries::route('/')];
    }
}
