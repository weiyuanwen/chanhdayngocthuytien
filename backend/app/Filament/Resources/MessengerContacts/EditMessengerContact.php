<?php

namespace App\Filament\Resources\MessengerContacts;

use App\Models\MessengerContact;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMessengerContact extends EditRecord
{
    protected static string $resource = MessengerContactResource::class;

    public function getSubheading(): ?string
    {
        return $this->record->contact_name.' · '.$this->record->conversation_url;
    }

    /** @param MessengerContact $record */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->assignPhone($data['phone'] ?? null);

        return $record;
    }
}
