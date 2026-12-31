<?php

namespace App\Filament\Resources\Newsletters;

use App\Enums\DeliveryStatus;
use App\Enums\NewsletterStatus;
use App\Models\Newsletter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NewsletterResource extends Resource
{
    protected static ?string $model = Newsletter::class;

    protected static ?string $modelLabel = 'buletin';

    protected static ?string $pluralModelLabel = 'Buletin';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->schema([
                TextInput::make('subject')->label('Tajuk emel')->required()->maxLength(150)->helperText('Tajuk yang pendek lebih mudah dibaca di telefon.'),
                TextInput::make('preheader')->label('Ayat pembuka')->maxLength(150)->helperText('Dipaparkan di sebelah tajuk dalam Inbox, sebelum emel dibuka.'),
                RichEditor::make('body')->label('Isi')->required()->maxLength(100000)
                    ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3'], ['blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll(fn () => Newsletter::where('status', NewsletterStatus::Menghantar)->exists() ? '20s' : null)
            ->modifyQueryUsing(fn ($query) => $query->with('creator')->withCount([
                'deliveries',
                'deliveries as sent_count' => fn ($query) => $query->where('status', DeliveryStatus::Dihantar),
                'deliveries as failed_count' => fn ($query) => $query->where('status', DeliveryStatus::Gagal),
            ]))
            ->columns([
                TextColumn::make('subject')->label('Tajuk')->searchable()->wrap()->extraCellAttributes(['style' => 'min-width: 14rem'])
                    ->description(fn (Newsletter $record) => $record->creator?->name),
                TextColumn::make('status')->badge()
                    ->description(fn (Newsletter $record) => $record->status === NewsletterStatus::Menghantar && $record->paused_until?->isFuture() ? 'Server emel menolak. Cuba lagi '.$record->paused_until->format('g:i A') : null),
                TextColumn::make('sent_count')->label('Dihantar')
                    ->formatStateUsing(fn (Newsletter $record) => $record->status === NewsletterStatus::Draf ? 'Belum' : "{$record->sent_count} / {$record->deliveries_count}")
                    ->description(fn (Newsletter $record) => $record->failed_count ? "{$record->failed_count} gagal" : null),
                TextColumn::make('started_at')->label('Mula dihantar')->dateTime('j M Y, g:i A')->placeholder('Belum'),
            ])
            ->recordActions([
                ...array_filter(NewsletterActions::all(), fn (Action $action) => $action->getName() === 'send'),
                ActionGroup::make([
                    ...array_filter(NewsletterActions::all(), fn (Action $action) => $action->getName() !== 'send'),
                    EditAction::make(),
                ])->label('Lagi'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNewsletters::route('/'),
            'create' => Pages\CreateNewsletter::route('/create'),
            'edit' => Pages\EditNewsletter::route('/{record}/edit'),
        ];
    }
}
