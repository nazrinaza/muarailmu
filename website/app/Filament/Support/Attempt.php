<?php

namespace App\Filament\Support;

use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

/** Jalankan tindakan staf, dan papar sebab penolakan sebagai notifikasi. */
final class Attempt
{
    public static function run(callable $action, string $success): void
    {
        try {
            $action();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($success)->send();
    }
}
