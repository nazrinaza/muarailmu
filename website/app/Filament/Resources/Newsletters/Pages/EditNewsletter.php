<?php

namespace App\Filament\Resources\Newsletters\Pages;

use App\Filament\Resources\Newsletters\NewsletterActions;
use App\Filament\Resources\Newsletters\NewsletterResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNewsletter extends EditRecord
{
    protected static string $resource = NewsletterResource::class;

    /** Menghantar hanya dari senarai, supaya perubahan yang belum disimpan tidak tertinggal. */
    protected function getHeaderActions(): array
    {
        $actions = array_filter(NewsletterActions::all(), fn ($action) => in_array($action->getName(), ['preview', 'test'], true));

        return [...array_values($actions), DeleteAction::make()];
    }
}
