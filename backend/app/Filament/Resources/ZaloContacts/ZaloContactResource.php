<?php

namespace App\Filament\Resources\ZaloContacts;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\ZaloContact;
use App\Support\AdminPermission;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ZaloContactResource extends Resource
{
    protected static ?string $slug = 'khach-zalo';

    protected static ?string $model = ZaloContact::class;

    protected static ?string $modelLabel = 'khách Zalo';

    protected static ?string $pluralModelLabel = 'khách Zalo';

    protected static ?string $navigationLabel = 'Khách Zalo';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedChatBubbleOvalLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Khách hàng';

    public static function canViewAny(): bool { return AdminPermission::allows(auth()->user(), 'zalo-contacts'); }
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')->columns([
            ImageColumn::make('avatar_url')->label('Ảnh')->circular()->extraImgAttributes(['referrerpolicy' => 'no-referrer', 'loading' => 'lazy']),
            TextColumn::make('zalo_name')->label('Tên Zalo')->searchable()->placeholder('Chưa tìm thấy'),
            TextColumn::make('customer.name')->label('Khách hàng')->searchable()
                ->url(fn (ZaloContact $record) => $record->customer && ! $record->customer->trashed() ? CustomerResource::getUrl('edit', ['record' => $record->customer]) : null),
            TextColumn::make('customer.phone')->label('Điện thoại')->searchable(),
            TextColumn::make('zalo_account_name')->label('Tài khoản gửi')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('sent_count')->label('Đã gửi (số lần)')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('last_sent_at')->label('Gửi gần nhất')->dateTime('d/m/Y H:i')->sortable()->placeholder('Chưa gửi'),
            TextColumn::make('last_sent_message')->label('Nội dung đã gửi')->searchable()->wrap()->limit(120)->extraAttributes(['style' => 'min-width: 14rem'])
                ->tooltip(fn (ZaloContact $record) => $record->last_sent_message)->placeholder('—'),
            TextColumn::make('blocked_reason')->label('Bị chặn')->color('danger')->wrap()->placeholder('—')
                ->description(fn (ZaloContact $record) => $record->blocked_at?->format('d/m/Y H:i')),
            TextColumn::make('updated_at')->label('Cập nhật')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            TernaryFilter::make('last_sent_at')->label('Trạng thái gửi tin')->nullable()
                ->placeholder('Tất cả')->trueLabel('Đã gửi tin nhắn')->falseLabel('Chưa gửi tin nhắn'),
            TernaryFilter::make('blocked_at')->label('Bị chặn')->nullable()
                ->placeholder('Tất cả')->trueLabel('Đã bị chặn')->falseLabel('Không bị chặn'),
        ])->recordActions([
            Action::make('block')->label('Ngừng gửi')->color('danger')->requiresConfirmation()
                ->visible(fn (ZaloContact $record) => $record->blocked_at === null)
                ->action(fn (ZaloContact $record) => $record->block('Khách yêu cầu ngừng nhận tin')),
            Action::make('unblock')->label('Bỏ chặn')->requiresConfirmation()
                ->visible(fn (ZaloContact $record) => $record->blocked_at !== null)
                ->action(fn (ZaloContact $record) => $record->unblock()),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListZaloContacts::route('/')];
    }
}
