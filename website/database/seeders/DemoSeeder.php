<?php

namespace Database\Seeders;

use App\Console\Commands\InstallApp;
use App\Enums\Region;
use App\Enums\Role;
use App\Models\Article;
use App\Models\Book;
use App\Models\Event;
use App\Models\ShippingRate;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Data rekaan: stok, berat, kadar pos, program, artikel. Akaun staf demo hanya di komputer pembangun. */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'demo-muara-ilmu';

    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'staging')) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di produksi.');
        }

        $this->call(DatabaseSeeder::class);
        Book::query()->whereNotNull('price_west_sen')->update(['stock' => 20, 'weight_g' => 350]);

        foreach ([[Region::Barat, 1000, 800], [Region::Barat, 3000, 1200], [Region::Timur, 1000, 1500], [Region::Timur, 3000, 2800]] as [$region, $weight, $price]) {
            ShippingRate::firstOrCreate(['region' => $region, 'max_weight_g' => $weight], ['price_sen' => $price]);
        }

        $this->staff();
        $this->events();
        $this->article();
    }

    /** Kata laluan demo tertulis dalam kod, jadi ia tidak boleh wujud di alamat awam walaupun APP_ENV tersilap. */
    private function staff(): void
    {
        $emails = array_map(fn (Role $role) => "{$role->value}@muarailmu.test", Role::cases());

        if (app()->environment('staging') || ! InstallApp::isLocalAddress()) {
            User::whereIn('email', $emails)->delete();

            return;
        }

        foreach (Role::cases() as $i => $role) {
            User::firstOrCreate(['email' => $emails[$i]], ['name' => $role->getLabel(), 'password' => self::PASSWORD, 'role' => $role]);
        }
    }

    private function events(): void
    {
        $day = fn (int $days, int $hour) => now()->addDays($days)->setTime($hour, 0);

        foreach ([
            ['slug' => 'contoh-kuliah-percuma', 'title' => 'Contoh: Kuliah percuma dengan had tempat', 'type' => 'kuliah', 'starts_at' => $day(10, 20), 'ends_at' => $day(10, 22), 'venue' => 'Dewan Contoh', 'capacity' => 2],
            ['slug' => 'contoh-kelas-berbayar', 'title' => 'Contoh: Kelas pengajian berbayar', 'type' => 'kelas', 'starts_at' => $day(17, 9), 'ends_at' => $day(17, 13), 'venue' => 'Dewan Contoh', 'capacity' => 30, 'fee_sen' => 2000],
            ['slug' => 'contoh-kelas-dalam-talian', 'title' => 'Contoh: Kelas dalam talian', 'type' => 'kelas', 'starts_at' => $day(24, 21), 'ends_at' => $day(24, 22), 'is_online' => true, 'online_url' => 'https://meet.example.com/contoh'],
        ] as $event) {
            Event::firstOrCreate(['slug' => $event['slug']], $event + ['description' => 'Program rekaan untuk menguji laman.', 'published_at' => now()->startOfMinute()]);
        }
    }

    private function article(): void
    {
        Article::firstOrCreate(['slug' => 'contoh-artikel'], [
            'title' => 'Contoh: Susun atur artikel', 'author' => 'Penulis Contoh', 'category' => 'Contoh', 'status' => 'lulus', 'published_at' => now()->startOfMinute(),
            'excerpt' => 'Artikel rekaan untuk menguji teks, petikan Arab dan rujukan.',
            'body' => [
                ['type' => 'teks', 'data' => ['html' => '<p>Perenggan ini hanya untuk menguji susun atur. <strong>Teks tebal</strong> dan <a href="/kitab">pautan</a> kelihatan seperti ini.</p><h2>Tajuk kecil</h2><ul><li>Perkara pertama</li><li>Perkara kedua</li></ul>']],
                ['type' => 'dalil', 'data' => ['arabic' => 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ', 'translation' => 'Dengan nama Allah, Yang Maha Pemurah, lagi Maha Mengasihani.', 'source' => 'Surah al-Fatihah, 1:1']],
                ['type' => 'teks', 'data' => ['html' => '<p>Perenggan selepas petikan.</p>']],
            ],
            'references' => ['Rujukan contoh, halaman 1'],
        ]);
    }
}
