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
use UnitEnum;
class ConsultationResource extends Resource {
    protected static ?string $model=ConsultationRequest::class;
    protected static ?string $navigationLabel='Yêu cầu tư vấn';
    protected static string|UnitEnum|null $navigationGroup='Khách hàng';
    public static function canCreate(): bool { return false; }
    public static function canViewAny(): bool { return \App\Support\AdminPermission::allows(auth()->user(), 'consultations'); }
    public static function canView($record): bool { return self::canViewAny(); }
    public static function canEdit($record): bool { return self::canViewAny(); }
    public static function canDelete($record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }
    public static function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('customer_name')->label('Khách hàng')->disabled(),
            TextInput::make('phone')->label('Điện thoại')->disabled(),
            TextInput::make('email')->label('Email')->disabled(),
            TextInput::make('topic')->label('Nhu cầu')->disabled(),
            Textarea::make('message')->label('Nội dung')->disabled()->columnSpanFull(),
            Select::make('status')->label('Trạng thái')->options(['new'=>'Mới','contacted'=>'Đã liên hệ','closed'=>'Hoàn tất'])->required(),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->columns([
            TextColumn::make('customer_name')->label('Khách hàng')->searchable(),
            TextColumn::make('phone')->label('Điện thoại')->searchable(),
            TextColumn::make('topic')->label('Nhu cầu'),
            TextColumn::make('status')->label('Trạng thái')->badge(),
            TextColumn::make('created_at')->label('Ngày nhận')->dateTime()->sortable(),
        ])->defaultSort('created_at','desc')->recordActions([EditAction::make()]);
    }
    public static function getPages(): array { return ['index'=>ListConsultations::route('/'),'edit'=>EditConsultation::route('/{record}/edit')]; }
}
