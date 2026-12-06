<?php

namespace App\Filament\Resources\StorefrontEntries;

use App\Filament\Resources\StorefrontEntries\Pages\EditStorefrontEntry;
use App\Filament\Resources\StorefrontEntries\Pages\ListStorefrontEntries;
use App\Models\StorefrontEntry;
use App\Support\AdminPermission;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class StorefrontEntryResource extends Resource
{
    protected static ?string $slug = 'trang-mo-ta-san-pham';

    protected static ?string $model = StorefrontEntry::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Trang và mô tả sản phẩm';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

    public static function canViewAny(): bool
    {
        return AdminPermission::allows(auth()->user(), 'storefront-entries');
    }

    public static function canView($record): bool
    {
        return self::canViewAny();
    }

    public static function canEdit($record): bool
    {
        return self::canViewAny();
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kind')->label('Loại nội dung')->disabled(),
            TextInput::make('slug')->label('Đường dẫn cố định')->disabled(),
            TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
            Textarea::make('summary')->label('Tóm tắt')->columnSpanFull(),
            RichEditor::make('body')->label('Nội dung trang')
                ->helperText('Ảnh chèn bằng URL đã duyệt từ Thư viện ảnh. Khi phát hành HTML được làm sạch.')
                ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo'])
                ->columnSpanFull(),
            TextInput::make('image_url')->label('Ảnh nội bộ')
                ->helperText('Sao chép URL /storage/editorial/... từ Thư viện ảnh hoặc dùng ảnh /images/... có sẵn.')
                ->maxLength(255)
                ->suffixAction(Action::make('openMedia')->label('Thư viện ảnh')
                    ->icon('heroicon-o-photo')->url(route('filament.admin.resources.thu-vien-anh.index'))->openUrlInNewTab()),
            Toggle::make('is_published')->label('Xuất bản')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('kind')->label('Loại'),
            TextColumn::make('title')->label('Tiêu đề')->searchable(),
            TextColumn::make('slug')->label('Đường dẫn')->searchable(),
            IconColumn::make('is_published')->label('Xuất bản')->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStorefrontEntries::route('/'), 'edit' => EditStorefrontEntry::route('/{record}/edit')];
    }
}
