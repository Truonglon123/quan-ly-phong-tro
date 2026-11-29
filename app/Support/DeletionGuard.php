<?php

namespace App\Support;

use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class DeletionGuard
{
    public static function reasonFor(Model $record, bool $force): ?string
    {
        if (! method_exists($record, 'deletionBlockedReason')) {
            return null;
        }

        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($record), true);

        if ($usesSoftDeletes && ! $force) {
            return null;
        }

        return $record->deletionBlockedReason();
    }

    public static function guardRecord(object $action, Model $record, bool $force): void
    {
        $reason = static::reasonFor($record, $force);

        if (! $reason) {
            return;
        }

        Notification::make()
            ->title('Không thể xóa')
            ->body($reason)
            ->danger()
            ->persistent()
            ->send();

        $action->cancel();
    }

    public static function guardRecords(object $action, Collection $records, bool $force): void
    {
        $reasons = $records
            ->map(fn(Model $record) => static::reasonFor($record, $force))
            ->filter();

        if ($reasons->isEmpty()) {
            return;
        }

        $body = new HtmlString(
            '<strong>' . e($reasons->count() . '/' . $records->count()) . ' bản ghi không thể xóa:</strong><br>'
                . $reasons->map(fn($reason) => '• ' . e($reason))->implode('<br>')
                . '<br>Hãy bỏ chọn các bản ghi trên rồi thử lại.'
        );

        Notification::make()
            ->title('Không thể xóa hàng loạt')
            ->body($body)
            ->danger()
            ->persistent()
            ->send();

        $action->cancel();
    }
}
