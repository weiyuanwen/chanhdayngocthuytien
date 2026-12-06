<?php

namespace App\Filament\Resources\Orders\Pages\Concerns;

use Livewire\Attributes\Locked;

trait HasOrderImportFeedback
{
    #[Locked]
    public ?string $orderImportError = null;

    #[Locked]
    public ?array $orderImportResult = null;
}
