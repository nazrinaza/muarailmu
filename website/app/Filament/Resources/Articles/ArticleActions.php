<?php

namespace App\Filament\Resources\Articles;

use App\Actions\ReviewArticle;
use App\Enums\ArticleStatus;
use App\Models\Article;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;

final class ArticleActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        $done = fn (string $title) => Notification::make()->success()->title($title)->send();

        return [
            Action::make('preview')->label('Pratonton')->color('gray')->url(fn (Article $record) => route('articles.show', $record->slug), shouldOpenInNewTab: true),

            Action::make('submit')->label('Hantar untuk semakan')->authorize('update')->requiresConfirmation()
                ->visible(fn (Article $record) => $record->status === ArticleStatus::Draf)
                ->action(function (Article $record) use ($done): void {
                    app(ReviewArticle::class)->submit($record);
                    $done('Dihantar untuk semakan');
                }),

            Action::make('approve')->label('Luluskan')->authorize('approve')
                ->visible(fn (Article $record) => $record->status !== ArticleStatus::Lulus)
                ->modalDescription('Semak setiap teks Arab, terjemahan dan sumber dalam pratonton sebelum meluluskan.')
                ->schema([DateTimePicker::make('published_at')->label('Terbit pada')->seconds(false)->helperText('Kosongkan untuk terbit sekarang.')])
                ->action(function (Article $record, array $data) use ($done): void {
                    app(ReviewArticle::class)->approve($record, auth()->user(), filled($data['published_at']) ? Carbon::parse($data['published_at']) : null);
                    $done($record->isPublished() ? 'Artikel sudah terbit' : 'Artikel dijadualkan');
                }),

            Action::make('sendBack')->label(fn (Article $record) => $record->status === ArticleStatus::Lulus ? 'Tarik balik' : 'Pulangkan kepada penulis')
                ->color('danger')->authorize('sendBack')
                ->visible(fn (Article $record) => $record->status !== ArticleStatus::Draf)
                ->modalDescription('Artikel kembali menjadi draf dan tidak dipaparkan di laman.')
                ->schema([Textarea::make('review_note')->label('Ulasan untuk penulis')->maxLength(500)])
                ->action(function (Article $record, array $data) use ($done): void {
                    app(ReviewArticle::class)->sendBack($record, $data['review_note'] ?? null);
                    $done('Artikel kembali menjadi draf');
                }),
        ];
    }
}
