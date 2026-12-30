<?php

namespace App\Actions;

use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Salin program setiap minggu. Setiap minggu ialah baris sendiri, supaya satu minggu boleh dibatalkan tanpa yang lain. */
final class RepeatEvent
{
    /** @return int Bilangan program baharu. Minggu yang sudah wujud dilangkau. */
    public function handle(Event $event, int $weeks): int
    {
        return DB::transaction(function () use ($event, $weeks): int {
            $event->series_id ??= (string) Str::ulid();
            $event->save();
            $created = 0;

            foreach (range(1, $weeks) as $week) {
                $start = $event->starts_at->addWeeks($week);

                if (Event::where('series_id', $event->series_id)->where('starts_at', $start)->exists()) {
                    continue;
                }

                $slug = Str::slug($event->title).'-'.$start->format('Y-m-d');

                $copy = $event->replicate(['cancelled_at', 'seats_taken'])->fill([
                    'slug' => Event::where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug,
                    'starts_at' => $start,
                    'ends_at' => $event->ends_at->addWeeks($week),
                    'registration_closes_at' => $event->registration_closes_at?->addWeeks($week),
                ]);
                $copy->save();
                $created++;
            }

            return $created;
        });
    }
}
