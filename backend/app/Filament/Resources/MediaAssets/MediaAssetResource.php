<?php

namespace App\Filament\Resources\MediaAssets;

use App\Filament\Resources\MediaAssets\Pages\CreateMediaAsset;
use App\Filament\Resources\MediaAssets\Pages\EditMediaAsset;
use App\Filament\Resources\MediaAssets\Pages\ListMediaAssets;
use App\Models\MediaAsset;
use App\Support\AdminPermission;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use UnitEnum;

class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static ?string $navigationLabel = 'Thư viện ảnh';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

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
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('upload')->label('Tải ảnh lên')
                ->disk('public')->directory('editorial/incoming')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif'])
                ->maxSize(8192)->image()->required()->visibleOn('create')
                ->helperText('JPEG, PNG, WebP, AVIF · tối đa 8 MB · tự kiểm tra và chống trùng ảnh'),
            ImageEntry::make('preview')
                ->label('Xem trước ảnh')->imageHeight(240)
                ->state(fn (MediaAsset $record): string => route('admin.media.preview', [$record, 'large']))
                ->alt(fn (MediaAsset $record): string => $record->alt_text ?: $record->filename)
                ->visibleOn('edit'),
            View::make('filament.media-assets.path')->visibleOn('edit'),
            TextInput::make('alt_text')->label('Mô tả thay thế (alt)')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('preview')->label('Ảnh xem trước')
                ->state(fn (MediaAsset $record): string => route('admin.media.preview', [$record, 'small']))
                ->imageHeight(72)->imageWidth(96)
                ->extraImgAttributes(['loading' => 'lazy', 'decoding' => 'async'])
                ->alt(fn (MediaAsset $record): string => $record->alt_text ?: $record->filename)
                ->url(fn (MediaAsset $record): string => $record->public_url)->openUrlInNewTab(),
            TextColumn::make('filename')->label('Tên tệp')
                ->formatStateUsing(fn (MediaAsset $record): string => substr($record->sha256, 0, 6).'.'.pathinfo($record->path, PATHINFO_EXTENSION))
                ->tooltip(fn (MediaAsset $record): string => $record->filename)
                ->searchable(['filename', 'sha256']),
            TextColumn::make('alt_text')->label('Mô tả')->limit(35)->searchable(),
            ViewColumn::make('public_url')->label('Đường dẫn ảnh')
                ->view('filament.media-assets.path')->disabledClick(),
            TextColumn::make('size_bytes')->label('Dung lượng gốc')->formatStateUsing(fn (int $state) => round($state / 1024).' KB')->sortable(),
            TextColumn::make('disk')->label('Nơi lưu')->badge()
                ->formatStateUsing(fn (string $state): string => $state === 'r2' ? 'Cloudflare R2' : 'Máy chủ'),
            TextColumn::make('archived_status')->label('Trạng thái')->badge()
                ->getStateUsing(fn (MediaAsset $record) => $record->archived_at ? 'Đã lưu trữ' : 'Đang dùng')
                ->color(fn (MediaAsset $record) => $record->archived_at ? 'gray' : 'success'),
            TextColumn::make('created_at')->label('Ngày tải')->dateTime()->sortable(),
        ])->defaultSort('created_at', 'desc')->recordActions([
            EditAction::make(),
            Action::make('archive')->label('Lưu trữ')->icon('heroicon-o-archive-box')
                ->color('warning')->visible(fn (MediaAsset $record) => ! $record->archived_at)
                ->requiresConfirmation()->modalDescription('Lưu trữ ẩn ảnh khỏi công việc biên tập, nhưng giữ nguyên tệp để bảo vệ bài viết đã phát hành.')
                ->action(fn (MediaAsset $record) => $record->update(['archived_at' => now()])),
            Action::make('restore')->label('Khôi phục')->icon('heroicon-o-arrow-uturn-left')
                ->visible(fn (MediaAsset $record) => (bool) $record->archived_at)
                ->action(fn (MediaAsset $record) => $record->update(['archived_at' => null])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMediaAssets::route('/'), 'create' => CreateMediaAsset::route('/create'), 'edit' => EditMediaAsset::route('/{record}/edit')];
    }
}
