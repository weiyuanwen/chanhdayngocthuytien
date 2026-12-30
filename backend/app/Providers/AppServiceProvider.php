<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Support\AdminAudit::register();

        // Phones show the edit button in tables as a bare icon (filament.topbar-mark-style).
        \Filament\Actions\EditAction::configureUsing(fn (\Filament\Actions\EditAction $action) => $action->extraAttributes(['class' => 'ntt-edit-action']));

        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:51200']]);

        RateLimiter::for('checkout', function (Request $request): array {
            return [
                Limit::perMinute(10)->by('checkout:ip:'.$request->ip()),
                Limit::perMinute(120)->by('checkout:global'),
            ];
        });

        RateLimiter::for('consultations', fn (Request $request) =>
            Limit::perMinute(5)->by('consultations:ip:'.$request->ip())
        );
    }
}
