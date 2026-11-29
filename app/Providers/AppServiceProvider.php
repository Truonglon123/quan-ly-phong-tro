<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Support\DeletionGuard;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Illuminate\Database\Eloquent\Model;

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
        DeleteAction::configureUsing(fn($action) => $action->before(
            fn($action, Model $record) => DeletionGuard::guardRecord($action, $record, force: false)
        ));

        ForceDeleteAction::configureUsing(fn($action) => $action->before(
            fn($action, Model $record) => DeletionGuard::guardRecord($action, $record, force: true)
        ));

        DeleteBulkAction::configureUsing(fn($action) => $action->before(
            fn($action, $records) => DeletionGuard::guardRecords($action, $records, force: false)
        ));

        ForceDeleteBulkAction::configureUsing(fn($action) => $action->before(
            fn($action, $records) => DeletionGuard::guardRecords($action, $records, force: true)
        ));
    }
}
