<?php

namespace App\Filament\Resources\Newsletters\Pages;

use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Models\Contact;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNewsletters extends ListRecords
{
    protected static string $resource = NewsletterResource::class;

    public function getSubheading(): string
    {
        return Contact::subscribed()->distinct()->count('email').' pelanggan aktif';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
