<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Orders\Actions\QuickOrderAction;
use Filament\Actions\Action;

class Dashboard extends \Filament\Pages\Dashboard
{
    /** Opened by the button in filament.admin-quick-actions. */
    public function quickOrderAction(): Action
    {
        return QuickOrderAction::make();
    }
}
