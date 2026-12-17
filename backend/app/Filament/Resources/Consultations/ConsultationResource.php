<?php
namespace App\Filament\Resources\Consultations;
use App\Models\ConsultationRequest;
use App\Filament\Resources\Consultations\Pages\ListConsultations;
use App\Filament\Resources\Consultations\Pages\EditConsultation;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use App\Support\ConsultationDeletion;
use Illuminate\Database\Eloquent\Collection;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
class ConsultationResource extends Resource {
    protected static ?string $slug = 'yeu-cau-tu-van';

    protected static ?string $model=ConsultationRequest::class;
    protected static ?string $modelLabel = 'yêu cầu tư vấn';
    protected static ?string $pluralModelLabel = 'yêu cầu tư vấn';
    protected static ?string $navigationLabel='Yêu cầu tư vấn';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight;
    protected static string|UnitEnum|null $navigationGroup='Khách hàng';
    private const TOPICS = ['seedling'=>'Tư vấn cây giống','technical'=>'Hỗ trợ kỹ thuật','dealership'=>'Đăng ký đại lý','promotion'=>'Tư vấn ưu đãi','other'=>'Nhu cầu khác',ConsultationRequest::TOPIC_NEWSLETTER=>'Đăng ký nhận tin'];
    public const STATUSES = ['new'=>'Mới','contacted'=>'Đã liên hệ','closed'=>'Hoàn tất'];
    public static function canCreate(): bool { return false; }
    public static function canViewAny(): bool { return \App\Support\AdminPermission::allows(auth()->user(), 'consultations'); }
    public static function canView($record): bool { return self::canViewAny(); }
    public static function canEdit($record): bool { return self::canViewAny(); }
    public static function canDelete($record): bool { return self::canViewAny() && ConsultationDeletion::allowed(); }
    public static function canDeleteAny(): bool { return self::canViewAny() && ConsultationDeletion::allowed(); }
    public static function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('id')->label('Mã yêu cầu')->prefix('#')->disabled(),
            TextInput::make('customer_name')->label('Khách hàng')->disabled(),
            TextInput::make('phone')->label('Điện thoại')->disabled(),
            TextInput::make('email')->label('Thư điện tử')->disabled(),
            Select::make('topic')->label('Nhu cầu')->options(self::TOPICS)->disabled(),
            Textarea::make('message')->label('Nội dung')->disabled()->columnSpanFull(),
            Select::make('status')->label('Trạng thái')->options(self::STATUSES)->required(),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->columns([
            TextColumn::make('id')->label('Mã yêu cầu')->prefix('#')->sortable()
                ->searchable(query: function (Builder $query, string $search): Builder {
                    $number = ltrim(trim($search), '#');
                    return ctype_digit($number) && strlen($number) <= 18
                        ? $query->whereKey($number) : $query->whereRaw('1 = 0');
                }),
            TextColumn::make('customer_name')->label('Khách hàng')->searchable(),
            TextColumn::make('phone')->label('Điện thoại')->searchable(),
            TextColumn::make('topic')->label('Nhu cầu')->formatStateUsing(fn (string $state): string => self::TOPICS[$state] ?? $state),
            TextColumn::make('status')->label('Trạng thái')->badge()->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state)->color(fn (string $state): string => match ($state) {'new'=>'warning','contacted'=>'info','closed'=>'success',default=>'gray'}),
            TextColumn::make('created_at')->label('Ngày nhận')->dateTime()->sortable(),
        ])->defaultSort('created_at','desc')->defaultPaginationPageOption(25)
            ->filtersTriggerAction(fn (\Filament\Actions\Action $action) => $action->button()->label('Lọc'))
            ->filters([
                SelectFilter::make('status')->label('Trạng thái')->options(self::STATUSES),
                SelectFilter::make('topic')->label('Nhu cầu')->options(self::TOPICS),
            ])->recordActions([
                EditAction::make(),
                Action::make('hide')->label('Xóa tạm')->icon('heroicon-o-trash')->color('danger')
                    ->visible(fn () => self::canDeleteAny())->requiresConfirmation()
                    ->modalDescription('Yêu cầu sẽ được ẩn khỏi danh sách.')
                    ->action(function (ConsultationRequest $record): void {
                        abort_unless(self::canDelete($record), 403);
                        $record->delete();
                    })->successNotificationTitle('Đã ẩn yêu cầu'),
            ])->toolbarActions([
                BulkAction::make('hideSelected')->label('Xóa các dòng đã chọn')->icon('heroicon-o-trash')->color('danger')
                    ->visible(fn () => self::canDeleteAny())->requiresConfirmation()
                    ->modalDescription('Các yêu cầu đã chọn sẽ được ẩn khỏi danh sách.')
                    ->action(function (Collection $records): void {
                        abort_unless(self::canDeleteAny(), 403);
                        foreach ($records as $record) {
                            abort_unless(self::canDelete($record), 403);
                            $record->delete();
                        }
                    })->deselectRecordsAfterCompletion()->successNotificationTitle('Đã ẩn các yêu cầu đã chọn'),
            ])->selectable(fn () => self::canDeleteAny());
    }
    public static function getPages(): array { return ['index'=>ListConsultations::route('/'),'edit'=>EditConsultation::route('/{record}/edit')]; }
}
