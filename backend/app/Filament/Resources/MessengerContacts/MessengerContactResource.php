<?php

namespace App\Filament\Resources\MessengerContacts;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use App\Models\MessengerContact;
use App\Rules\PhoneNumber;
use App\Support\AdminPermission;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MessengerContactResource extends Resource
{
    protected static ?string $slug = 'khach-messenger';

    protected static ?string $model = MessengerContact::class;

    protected static ?string $modelLabel = 'khách Messenger';

    protected static ?string $pluralModelLabel = 'khách Messenger';

    protected static ?string $navigationLabel = 'Khách Messenger';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|\UnitEnum|null $navigationGroup = 'Khách hàng';

    public static function canViewAny(): bool { return AdminPermission::allows(auth()->user(), 'messenger-contacts'); }
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return self::canViewAny(); }
    public static function canDelete($record): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('phone')->label('Điện thoại')->tel()->nullable()
                ->helperText('Nhập số để nối với khách hàng có cùng số; chưa có sẽ tạo khách mới. Để trống để gỡ liên kết.')
                ->mutateStateForValidationUsing(fn ($state) => filled($state) ? Customer::normalizePhone($state) : null)
                ->rule(fn (?MessengerContact $record): PhoneNumber => new PhoneNumber($record?->phone)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('first_seen_at', 'desc')->columns([
            TextColumn::make('contact_name')->label('Khách Messenger')->searchable(),
            TextColumn::make('conversation_url')->label('Hội thoại')->formatStateUsing(fn () => 'Mở hội thoại ↗')
                ->url(fn (MessengerContact $record) => $record->conversation_url, shouldOpenInNewTab: true),
            TextColumn::make('phone')->label('Điện thoại')->searchable()->placeholder('Chưa có'),
            TextColumn::make('customer.name')->label('Khách hàng')
                ->url(fn (MessengerContact $record) => $record->customer ? CustomerResource::getUrl('edit', ['record' => $record->customer]) : null),
            TextColumn::make('facebook_account_name')->label('Profile Facebook')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('last_message_at')->label('Tin nhắn cuối (ước tính)')->date('d/m/Y')->description(fn (MessengerContact $record) => $record->last_message_label)->sortable(),
            TextColumn::make('last_seen_at')->label('Thấy gần nhất')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('sent_count')->label('Đã gửi (số lần)')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('last_sent_at')->label('Gửi gần nhất')->dateTime('d/m/Y H:i')->sortable()->placeholder('Chưa gửi'),
            TextColumn::make('last_sent_message')->label('Nội dung đã gửi')->searchable()->wrap()->limit(120)->extraAttributes(['style' => 'min-width: 14rem'])
                ->tooltip(fn (MessengerContact $record) => $record->last_sent_message)
                ->placeholder(fn (MessengerContact $record) => $record->last_sent_at ? 'Không lưu nội dung' : '—'),
            TextColumn::make('blocked_reason')->label('Bị chặn')->color('danger')->wrap()->placeholder('—')
                ->description(fn (MessengerContact $record) => $record->blocked_at?->format('d/m/Y H:i')),
        ])->filters([
            TernaryFilter::make('blocked_at')->label('Bị chặn')->nullable()
                ->placeholder('Tất cả')->trueLabel('Đã bị chặn')->falseLabel('Không bị chặn'),
            TernaryFilter::make('last_sent_at')->label('Trạng thái gửi tin')->nullable()
                ->placeholder('Tất cả')->trueLabel('Đã gửi tin nhắn')->falseLabel('Chưa gửi tin nhắn'),
            TernaryFilter::make('phone')->label('Số điện thoại')->nullable()
                ->trueLabel('Đã có số')->falseLabel('Chưa có số'),
        ])->recordActions([
            EditAction::make()->label('Nhập SĐT')->extraAttributes([]),
            Action::make('unblock')->label('Bỏ chặn')->requiresConfirmation()
                ->visible(fn (MessengerContact $record) => $record->blocked_at !== null)
                ->action(fn (MessengerContact $record) => $record->unblock()),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMessengerContacts::route('/'),
            'edit' => EditMessengerContact::route('/{record}/edit'),
        ];
    }
}
