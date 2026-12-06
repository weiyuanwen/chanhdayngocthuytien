<?php

namespace App\Filament\Resources\Publications;

use App\Filament\Resources\Publications\Pages\CreatePublication;
use App\Filament\Resources\Publications\Pages\ListPublications;
use App\Models\StorefrontPublicationJob;
use App\Support\AdminPermission;
use App\Support\PublicationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PublicationResource extends Resource
{
    protected static ?string $slug = 'phat-hanh-website';

    protected static ?string $model = StorefrontPublicationJob::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Phát hành website';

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
        return false;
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
            FileUpload::make('snapshot')->label('Bản sao trang web hiện tại')
                ->disk('local')->directory('storefront-releases/uploads')
                ->acceptedFileTypes(['application/json', 'text/plain'])
                ->maxSize(12288)->required()
                ->helperText('Tải tệp frontend/src/data/migrated-content.json hiện tại. Hệ thống tạo bản candidate riêng, KHÔNG tự triển khai.'),
        ]);
    }

    private static function countFromSummary(StorefrontPublicationJob $record, string $field): int
    {
        $summary = json_decode((string) $record->summary, true);

        return count($summary[$field] ?? []);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->label('Phiên')->prefix('#')->sortable(),
            TextColumn::make('status')->label('Trạng thái')->badge()->formatStateUsing(fn (string $state) => match ($state) {
                'review' => 'Chờ kiểm duyệt','approved' => 'Đã duyệt, chờ build','built' => 'Đã build local',
                'failed' => 'Lỗi','processing' => 'Đang xử lý',default => $state,
            })->color(fn (string $state) => match ($state) {
                'failed' => 'danger','built' => 'success','review' => 'warning','approved' => 'info',default => 'gray'
            }),
            TextColumn::make('added')->label('Thêm')->getStateUsing(fn (StorefrontPublicationJob $r) => self::countFromSummary($r, 'added')),
            TextColumn::make('updated')->label('Sửa')->getStateUsing(fn (StorefrontPublicationJob $r) => self::countFromSummary($r, 'updated')),
            TextColumn::make('removed')->label('Gỡ')->getStateUsing(fn (StorefrontPublicationJob $r) => self::countFromSummary($r, 'removed')),
            TextColumn::make('candidate_sha256')->label('SHA-256')->limit(14)->copyable(),
            TextColumn::make('created_at')->label('Tạo lúc')->dateTime()->sortable(),
            TextColumn::make('error_message')->label('Lỗi')->limit(60)->toggleable(isToggledHiddenByDefault: true),
        ])->defaultSort('created_at', 'desc')->recordActions([
            Action::make('downloadCandidate')->label('Tải bản xem trước')->icon('heroicon-o-document-arrow-down')
                ->visible(fn (StorefrontPublicationJob $record) => filled($record->candidate_path))
                ->url(fn (StorefrontPublicationJob $record) => route('admin.publication.download', ['publication' => $record->id])),
            Action::make('approve')->label('Duyệt nội dung')->icon('heroicon-o-check-circle')
                ->visible(fn (StorefrontPublicationJob $record) => $record->status === 'review' && AdminPermission::role(auth()->user()) === 'admin')
                ->modalHeading('Duyệt candidate để build')
                ->modalDescription('Kiểm tra toàn bộ candidate và danh sách thay đổi trước khi nhập SHA-256. Duyệt KHÔNG tự deploy production.')
                ->form([
                    TextInput::make('confirm_sha')->label('Nhập đủ SHA-256 candidate')->required()->maxLength(64),
                    Checkbox::make('allow_removals')->label('Tôi xác nhận gỡ các nội dung đã liệt kê'),
                ])
                ->action(fn (StorefrontPublicationJob $record, array $data) => PublicationService::approve($record, auth()->user(), $data['confirm_sha'], (bool) ($data['allow_removals'] ?? false))),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPublications::route('/'), 'create' => CreatePublication::route('/create')];
    }
}
