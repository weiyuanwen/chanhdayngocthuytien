<?php
namespace App\Filament\Resources\StorefrontEntries;

use App\Models\StorefrontEntry;
use App\Filament\Resources\StorefrontEntries\Pages\ListStorefrontEntries;
use App\Filament\Resources\StorefrontEntries\Pages\EditStorefrontEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Toggle;
use Filament\Actions\EditAction;
use UnitEnum;

class StorefrontEntryResource extends Resource {
    protected static ?string $model=StorefrontEntry::class;
    protected static ?string $navigationLabel='Trang và mô tả sản phẩm';
    protected static string|UnitEnum|null $navigationGroup='Nội dung';
    public static function canViewAny(): bool { return \App\Support\AdminPermission::allows(auth()->user(), 'storefront-entries'); }
    public static function canView($record): bool { return self::canViewAny(); }
    public static function canEdit($record): bool { return self::canViewAny(); }
    public static function canDelete($record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }
    public static function canCreate(): bool { return false; }
    public static function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('kind')->label('Loại nội dung')->disabled(),
            TextInput::make('slug')->label('Đường dẫn cố định')->disabled(),
            TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
            Textarea::make('summary')->label('Tóm tắt')->columnSpanFull(),
            RichEditor::make('body')->label('Nội dung trang')->helperText('Xem trước và kiểm tra xuất bản ở bước release. Không nhúng iframe hoặc script.')->columnSpanFull(),
            TextInput::make('image_url')->label('Ảnh nội bộ')->helperText('Đường dẫn /images/... đã có trong thư mục public của storefront.'),
            Toggle::make('is_published')->label('Xuất bản')->required(),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->columns([
            TextColumn::make('kind')->label('Loại'),
            TextColumn::make('title')->label('Tiêu đề')->searchable(),
            TextColumn::make('slug')->label('Đường dẫn')->searchable(),
            IconColumn::make('is_published')->label('Xuất bản')->boolean(),
        ])->recordActions([EditAction::make()]);
    }
    public static function getPages(): array {
        return ['index'=>ListStorefrontEntries::route('/'),'edit'=>EditStorefrontEntry::route('/{record}/edit')];
    }
}
