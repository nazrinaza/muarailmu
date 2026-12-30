<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Katalog sebenar. Harga dan ISBN hanya diisi jika tercetak pada kulit kitab; selebihnya draf. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sujud = "Risalah buat hati yang pernah mencintai, namun memilih untuk reda, bukan memiliki.\n\nKitab ini menghimpunkan 40 soal jawab tentang cinta anak muda, daripada detik pertama hati bergetar hinggalah kepada cinta yang akhirnya dilepaskan dalam sujud. Bahasanya lembut, puitis dan membimbing jiwa untuk mengenali hakikat cinta yang berlandaskan syariat.";
        $tasawwuf = "Gabungan dua jilid.\n\nJilid pertama, Tasawwuf: Perlaksanaan al-Quran dan al-Sunnah, memperkenalkan asas-asas ilmu Tasawwuf yang berteraskan ajaran Islam: konsep Tasawwuf, maqam ihsan, tazkiyah al-nafs (penyucian jiwa), serta penjelasan terhadap syubhah dan salah faham tentang amalan kesufian.\n\nJilid kedua, Menyusuri Maqam Rohani dalam al-Quran dan al-Sunnah, membawa pembaca mendalami perjalanan kerohanian melalui taubat, sabar, syukur dan mahabbah kepada Allah SWT.";
        $wali = "Siapakah sebenarnya wali Allah? Apakah hakikat kewalian dan bagaimana seseorang hamba menempuh perjalanan menuju makrifatullah?\n\nKitab ini menyingkap hakikat kewalian daripada perspektif al-Quran, Sunnah dan khazanah pemikiran para ulama tasawuf muktabar.";

        $books = [
            ['title' => 'Sujud Sebuah Cinta', 'title_ar' => 'سجود الحب', 'isbn' => '978-629-94151-8-3', 'price' => [3500, 3500], 'cover' => 'sujud-sebuah-cinta', 'synopsis' => $sujud],
            ['title' => 'Tasawwuf: Perlaksanaan al-Quran dan al-Sunnah (Edisi Kemaskini)', 'slug' => 'tasawwuf-perlaksanaan-al-quran-dan-al-sunnah', 'title_ar' => 'التصوف تطبيق القرآن والسنة', 'isbn' => '978-629-94151-6-9', 'price' => [2500, 2700], 'cover' => 'tasawwuf', 'synopsis' => $tasawwuf],
            ['title' => 'Pencerahan Mata Hati dalam Mengenal Para Wali Kekasih Allah', 'slug' => 'pencerahan-mata-hati', 'cover' => 'pencerahan-mata-hati', 'synopsis' => $wali],
            ['title' => 'Kejernihan Hati Dengan Mengubati Segala Kecacatan'],
            ['title' => 'Sinar Hidupmu'],
            ['title' => '40 Hadis Pendek Akhlak Mulia'],
            ['title' => 'Solat Musafir'],
            ['title' => 'Syarah Hikam Ibnu Athoillah As-Sakandari'],
        ];

        foreach ($books as $data) {
            $cover = null;

            if (isset($data['cover'])) {
                $cover = "covers/{$data['cover']}.webp";
                Storage::disk('public')->put($cover, file_get_contents(__DIR__."/covers/{$data['cover']}.webp"));
            }

            Book::firstOrCreate(['slug' => $data['slug'] ?? Str::slug($data['title'])], [
                'title' => $data['title'],
                'title_ar' => $data['title_ar'] ?? null,
                'isbn' => $data['isbn'] ?? null,
                'author' => 'Johari Mohd Som al-Muari',
                'synopsis' => $data['synopsis'] ?? null,
                'cover_path' => $cover,
                'price_west_sen' => $data['price'][0] ?? null,
                'price_east_sen' => $data['price'][1] ?? null,
                'published_at' => isset($data['price']) ? now()->startOfMinute() : null,
            ]);
        }
    }
}
