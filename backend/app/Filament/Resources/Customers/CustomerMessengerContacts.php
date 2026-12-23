<?php

namespace App\Filament\Resources\Customers;

use App\Models\Customer;
use App\Models\MessengerContact;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class CustomerMessengerContacts extends TableWidget
{
    public Customer $record;

    public function table(Table $table): Table
    {
        return $table->heading('Hội thoại Messenger')
            ->query($this->record->messengerContacts()->getQuery())
            ->defaultSort('last_seen_at', 'desc')
            ->columns([
                TextColumn::make('contact_name')->label('Tên trên Messenger'),
                TextColumn::make('conversation_url')->label('Hội thoại')->formatStateUsing(fn () => 'Mở hội thoại ↗')
                    ->url(fn (MessengerContact $record) => $record->conversation_url, shouldOpenInNewTab: true),
                TextColumn::make('facebook_account_name')->label('Profile Facebook'),
                TextColumn::make('last_message_at')->label('Tin nhắn cuối (ước tính)')->date('d/m/Y')->description(fn ($record) => $record->last_message_label),
                TextColumn::make('last_seen_at')->label('Thấy gần nhất')->dateTime('d/m/Y H:i'),
            ]);
    }
}
