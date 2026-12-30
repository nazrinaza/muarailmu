<?php

namespace App\Filament\Resources\Articles;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static ?string $modelLabel = 'artikel';

    protected static ?string $pluralModelLabel = 'Artikel';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        return (string) Article::where('status', ArticleStatus::Semakan)->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Artikel menunggu semakan';
    }

    public static function form(Schema $schema): Schema
    {
        $images = ['image/jpeg', 'image/png', 'image/webp'];

        return $schema->columns(3)->components([
            Section::make('Tulisan')->columnSpan(2)->schema([
                TextInput::make('title')->label('Tajuk')->required()->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                Textarea::make('excerpt')->label('Ringkasan')->rows(3)->maxLength(300)->helperText('Dipaparkan dalam senarai artikel dan hasil carian Google.'),
                Builder::make('body')->label('Isi')->required()->minItems(1)->addActionLabel('Tambah blok')->blockNumbers(false)->collapsible()->blocks([
                    Block::make('teks')->label('Teks')->icon('heroicon-o-bars-3-bottom-left')->schema([
                        RichEditor::make('html')->hiddenLabel()->required()
                            ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3'], ['blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']]),
                    ]),
                    Block::make('dalil')->label('Ayat al-Quran, hadis atau petikan Arab')->icon('heroicon-o-book-open')->schema([
                        Textarea::make('arabic')->label('Teks Arab')->required()->rows(3)->maxLength(5000)->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar', 'style' => 'font-size: 1.5rem; line-height: 2']),
                        Textarea::make('translation')->label('Terjemahan')->rows(3)->maxLength(5000),
                        TextInput::make('source')->label('Sumber')->required()->maxLength(255)->placeholder('Contoh: Surah al-Fatihah, 1:1')
                            ->helperText('Wajib. Penyemak akan membandingkan teks dengan sumber ini.'),
                    ]),
                    Block::make('gambar')->label('Gambar')->icon('heroicon-o-photo')->schema([
                        FileUpload::make('path')->hiddenLabel()->required()->image()->disk('public')->directory('articles')->acceptedFileTypes($images)->maxSize(5120),
                        TextInput::make('alt')->label('Penerangan gambar')->required()->maxLength(255)->helperText('Untuk pembaca yang tidak dapat melihat gambar.'),
                        TextInput::make('caption')->label('Kapsyen')->maxLength(255),
                    ]),
                ]),
                Repeater::make('references')->label('Rujukan')->simple(TextInput::make('text')->required()->maxLength(500)->placeholder('Pengarang, judul, penerbit, halaman'))
                    ->defaultItems(0)->addActionLabel('Tambah rujukan'),
            ]),
            Section::make('Maklumat')->columnSpan(1)->schema([
                TextEntry::make('status')->badge()->visibleOn('edit'),
                TextEntry::make('review_note')->label('Ulasan penyemak')->visible(fn (?Article $record) => filled($record?->review_note)),
                TextEntry::make('published_at')->label('Terbit pada')->dateTime('j M Y, g:i A')->visible(fn (?Article $record) => $record?->published_at !== null),
                TextEntry::make('reviewer.name')->label('Diluluskan oleh')->visible(fn (?Article $record) => $record?->reviewer_id !== null),
                TextInput::make('slug')->label('Alamat URL')->required()->alphaDash()->unique()->maxLength(255),
                TextInput::make('author')->label('Penulis')->required()->maxLength(255)->default('Johari Mohd Som al-Muari'),
                TextInput::make('category')->label('Kategori')->maxLength(100)->datalist(fn () => Article::whereNotNull('category')->distinct()->pluck('category')->all()),
                FileUpload::make('cover_path')->label('Gambar utama')->image()->disk('public')->directory('articles')->acceptedFileTypes($images)->maxSize(5120),
                Select::make('book_id')->label('Kitab berkaitan')->relationship('book', 'title')->searchable()->preload(),
                Select::make('event_id')->label('Program berkaitan')->relationship('event', 'title')->searchable()->preload(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('creator'))
            ->columns([
                TextColumn::make('title')->label('Tajuk')->searchable()->wrap()->description(fn (Article $record) => $record->category),
                TextColumn::make('author')->label('Penulis'),
                TextColumn::make('creator.name')->label('Disediakan oleh')->placeholder('Tiada'),
                TextColumn::make('status')->badge(),
                TextColumn::make('published_at')->label('Terbit')->dateTime('j M Y, g:i A')->sortable()->placeholder('Belum'),
            ])
            ->filters([SelectFilter::make('status')->multiple()->options(ArticleStatus::class)])
            ->recordUrl(fn (Article $record) => auth()->user()->can('update', $record) ? static::getUrl('edit', ['record' => $record]) : route('articles.show', $record->slug))
            ->recordActions([...ArticleActions::all(), EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArticles::route('/'),
            'create' => Pages\CreateArticle::route('/create'),
            'edit' => Pages\EditArticle::route('/{record}/edit'),
        ];
    }
}
