<?php

namespace App\Filament\Resources\ArticleCategories;

use App\Models\ArticleCategory;
use App\Support\AdminPermission;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ArticleCategoryResource extends Resource
{
    protected static ?string $slug = 'chuyen-muc-bai-viet';

    protected static ?string $model = ArticleCategory::class;

    protected static ?string $modelLabel = 'chuyên mục';

    protected static ?string $pluralModelLabel = 'chuyên mục';

    protected static ?string $navigationLabel = 'Chuyên mục';

    protected static ?string $navigationParentItem = 'Bài viết';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return AdminPermission::allows(auth()->user(), 'articles');
    }

    public static function canCreate(): bool
    {
        return self::canViewAny();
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
        return self::canViewAny();
    }

    public static function canDeleteAny(): bool
    {
        return self::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin chuyên mục')
                ->description('Đặt tên ngắn gọn để nhân viên dễ chọn khi soạn bài.')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('name')
                        ->label('Tên chuyên mục')
                        ->placeholder('Ví dụ: Kỹ thuật trồng')
                        ->required()->maxLength(160)->live(debounce: 400)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?string $old, string $operation): void {
                            $slug = $get->string('slug');
                            if ($operation === 'create' && ($slug === '' || $slug === Str::slug((string) $old))) {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                    TextInput::make('slug')
                        ->label('Đường dẫn')
                        ->helperText('Tự tạo từ tên chuyên mục; chỉ sửa nếu cần.')
                        ->required()->maxLength(180)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')->unique(ignoreRecord: true),
                    TextInput::make('sort_order')->label('Thứ tự hiển thị')->numeric()->integer()->minValue(0)->default(0)->required(),
                    Toggle::make('is_active')->label('Cho phép chọn khi viết bài')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('name')->label('Tên chuyên mục')->searchable()->sortable()->wrap(),
            TextColumn::make('slug')->label('Đường dẫn')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('articles_count')->label('Số bài viết')->counts(['articles'])->sortable(),
            IconColumn::make('is_active')->label('Đang hoạt động')->boolean(),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make()->label('Xóa tạm')->modalHeading('Ẩn chuyên mục này?')
                ->modalDescription('Chuyên mục sẽ được ẩn khỏi danh sách chọn. Bài viết đã gắn chuyên mục vẫn được giữ nguyên.'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArticleCategories::route('/'),
            'create' => Pages\CreateArticleCategory::route('/create'),
            'edit' => Pages\EditArticleCategory::route('/{record}/edit'),
        ];
    }
}
