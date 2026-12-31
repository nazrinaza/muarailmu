# Dokumentasi Frontend Muara Ilmu

Versi 1.1, 30 Disember 2026. Untuk pembangun dan pereka. Warna dan nada ada dalam [brand-guide.html](brand-guide.html), laluan dan data dalam [backend.md](backend.md). Fasa 1 dan 2 sudah dibina dalam [`website/`](../website/); kod itu rujukan muktamad.

## 1. Teknologi

| Bahagian | Pilihan | Kegunaan |
|---|---|---|
| Templat | Blade | Semua halaman. HTML siap dari server, baik untuk SEO dan telefon lama |
| Interaktif | Borang HTML dan JavaScript biasa | Livewire digunakan oleh panel admin sahaja |
| CSS | Tailwind 4 | Utiliti yang merujuk kepada `tokens.css` |
| Binaan | Vite 8 | Dijalankan di komputer pembangun, bukan di cPanel |
| Font | Literata, Hanken Grotesk, Amiri | Disimpan di hosting sendiri |

Tiada React atau Vue. Halaman kitab, artikel dan program mesti boleh dibaca tanpa JavaScript.

## 2. Struktur

```text
resources/
  css/
    tokens.css        Salinan docs/tokens.css. Satu-satunya tempat nilai warna
    app.css           Pemetaan token kepada Tailwind
  js/app.js
  views/
    components/       layout, button, field, notice, book-card, event-card, article-card, calendar, fee
    pages/            home, books, events, registrations, articles, orders, pay, about, contact
    feeds/            RSS dan peta laman
    emails/
```

## 3. Token dan CSS

`tokens.css` ada dua lapisan. Komponen guna lapisan peranan sahaja.

| Lapisan | Contoh | Guna dalam komponen |
|---|---|---|
| Warna asas | `--mi-pena` | Tidak |
| Peranan | `--c-action` | Ya, melalui `bg-action` |

### `app.css` (Diuji)

```css
@import 'tailwindcss';
@import './tokens.css';

@source '../views/**/*.blade.php';

/* inline: utiliti merujuk terus kepada token peranan */
@theme inline {
    --color-bg: var(--c-bg);
    --color-surface: var(--c-surface);
    --color-brand: var(--c-surface-brand);
    --color-deep: var(--c-surface-deep);
    --color-ink: var(--c-text);
    --color-muted: var(--c-text-muted);
    --color-heading: var(--c-heading);
    --color-heading-on-brand: var(--c-heading-on-brand);
    --color-link: var(--c-link);
    --color-action: var(--c-action);
    --color-action-hover: var(--c-action-hover);
    --color-on-action: var(--c-on-action);
    --color-divider: var(--c-divider);
    --color-input: var(--c-input-border);
    --color-success: var(--c-success);
    --color-warning: var(--c-warning);
    --color-danger: var(--c-danger);

    --font-heading: var(--f-heading);
    --font-body: var(--f-body);
    --font-arabic: var(--f-arabic);

    --radius-control: var(--r-control);
    --radius-card: var(--r-card);
}

@layer base {
    body { @apply bg-bg text-ink font-body; font-size: var(--t-body); line-height: 1.65; }
    h1, h2, h3 { @apply font-heading text-heading; font-weight: 500; text-wrap: balance; }
    :focus-visible { outline: 3px solid var(--c-focus); outline-offset: 3px; }
    .on-brand :focus-visible { outline-color: var(--c-focus-on-brand); }
}
```

`@theme inline` membuatkan `bg-action` menjadi `var(--c-action)`. Tukar nilai dalam `tokens.css` dan seluruh laman berubah.

### Peraturan warna

- Butang emas sentiasa bertulisan gelap: `bg-action text-on-action`. Putih atas emas gagal kontras (2.41).
- Teks atau pautan emas atas latar cerah guna `text-link`, bukan `text-action`.
- Bekas berlatar biru mendapat kelas `on-brand`, supaya garis fokus bertukar kepada warna cerah.
- Satu butang emas bagi setiap bahagian skrin.

### Font dalam `vite.config.js` (Diuji)

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Literata', { weights: [400, 500] }),
                bunny('Hanken Grotesk', { weights: [400, 500, 600] }),
                bunny('Amiri', { weights: [400], subsets: ['arabic'] }),
            ],
        }),
        tailwindcss(),
    ],
});
```

Letak `@fonts(['literata', 'hanken-grotesk'])` dalam `<head>`, dan tambah `'amiri'` hanya pada halaman yang ada teks Arab, kerana saiznya kira-kira 109 KB. `@fonts` tanpa senarai akan memuatkan ketiga-tiganya di setiap halaman. Vite memuat turun font semasa binaan, jadi pelawat tidak menghubungi pelayan luar.

## 4. Susun atur

| Saiz | Lebar | Lajur kad | Header |
|---|---|---|---|
| Telefon | bawah 640px | 1, atau 2 untuk kitab | Menu burger, logo, troli |
| Tablet | 640 hingga 1023px | 2 | Menu burger, logo, troli |
| Desktop | 1024px ke atas | 3 hingga 4 | Menu penuh, carian, troli |

- Lebar maksimum 1200px. Artikel maksimum 68 aksara sebaris.
- Jarak antara bahagian: 64px di telefon, 96px di desktop.
- Reka untuk skrin 360px dahulu.

**Header:** Utama, Kedai Kitab, Ilmu & Artikel, Aktiviti Dakwah, Tentang Kami, Hubungi. Latar `#1F374F`, sama dengan latar logo, sehingga fail logo lutsinar diterima.

**Footer:** pautan, dasar, media sosial, Muara Ilmu Enterprise dan nombor SSM.

## 5. Komponen

| Komponen | Prop | Keadaan |
|---|---|---|
| `x-button` | `variant`: primary, outline, on-brand; `href` | hover, fokus, disabled, memproses |
| `x-book-card` | `book` | ada stok, stok rendah, habis, pra-tempah |
| `x-event-card` | `event` | dibuka, hampir penuh, penuh, tamat, dibatalkan |
| `x-article-card` | `article` | dengan atau tanpa gambar |
| `x-price` | `west`, `east`, dalam sen | satu harga, dua harga |
| `x-status` | `value` | Setiap `OrderStatus`, sentiasa dengan perkataan |
| `x-field` | `name`, `label`, `hint` | biasa, ralat, disabled |
| `x-arabic` | slot | `lang="ar" dir="rtl"` |

### Contoh `button.blade.php` (Diuji)

```blade
@props(['variant' => 'primary', 'href' => null])

@php
    $classes = [
        'primary' => 'bg-action text-on-action hover:bg-action-hover border-transparent',
        'outline' => 'text-heading border-heading hover:bg-brand hover:text-white',
        'on-brand' => 'text-white border-heading-on-brand hover:bg-deep',
    ][$variant].' inline-flex min-h-11 items-center justify-center gap-2 rounded-control border px-5 font-semibold disabled:opacity-60';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>{{ $slot }}</button>
@endif
```

`min-h-11` ialah 44px, saiz sentuhan minimum. Ada `href` menghasilkan pautan, tanpa `href` menghasilkan butang.

### Kad kitab

- Seluruh nisbah gambar 2:3 supaya kulit kitab tidak dipotong. Teks alt: `Kulit kitab {judul}`.
- Judul maksimum 3 baris. Jangan potong nama kitab di halaman butiran.
- Jika harga wilayah berbeza, papar `RM25.00` dan di bawahnya `Sabah/Sarawak RM27.00`.
- Tiada bintang atau bilangan ulasan sehingga ada ulasan sebenar.

## 6. Halaman

### Utama

1. Hero: potret Ustaz, slogan, butang "Terokai kitab" dan "Lihat aktiviti"
2. Kitab pilihan, 4 kad
3. Program akan datang, 3 kad
4. Artikel terkini, 3 kad
5. Tentang Ustaz Johari
6. Buletin: medan emel, satu butang, kemudian pengesahan melalui emel. Komponen `x-newsletter` turut berada di halaman artikel

Bahagian tanpa kandungan disembunyikan. Jangan isi dengan data contoh.

### Kedai dan butiran kitab

- Tapisan ditulis dalam URL (`/kitab?kategori=tasawuf`), supaya boleh dikongsi dan butang Back berfungsi.
- Susunan butiran di telefon: gambar, judul, harga, stok, butang, sinopsis, maklumat buku, kitab berkaitan.
- Butang "Tambah ke troli" melekat di bawah skrin telefon.

### Troli dan checkout

- Satu halaman: maklumat pembeli, alamat, cara penghantaran, ringkasan, bayar.
- Pilihan negeri mengemas kini harga dan pos. Beritahu perubahan itu: "Harga dikemas kini untuk Sabah/Sarawak".
- Tulis jumlah pada butang: "Bayar RM42.00".
- Selepas ditekan, butang dilumpuhkan dan bertulis "Membuka halaman bayaran...".
- Kotak persetujuan pemasaran tidak ditanda awal dan tidak wajib.

### Status pesanan

| Status | Tajuk | Tindakan |
|---|---|---|
| `menunggu_bayaran` | Kami sedang mengesahkan bayaran anda | Semak semula setiap 5 saat selama 1 minit, kemudian butang "Semak lagi" dan "Cuba bayar semula" |
| `perlu_semakan` | Bayaran diterima dan sedang disemak | Hubungi kami dengan nombor pesanan |
| `dibayar`, `diproses` | Terima kasih, bayaran diterima | Lihat resit |
| `dihantar` | Kitab dalam perjalanan | Jejak penghantaran |
| `selesai` | Pesanan selesai | Lihat kitab lain |
| `luput` | Tempoh pesanan sudah tamat | Pesan semula |
| `dipulangkan` | Bayaran telah dipulangkan | Hubungi kami |

Pelanggan boleh sampai di halaman ini sebelum callback SecurePay. Jangan tulis "gagal" hanya kerana status belum berubah. Amaran sebelum "Cuba bayar semula": semak akaun bank dahulu.

### Aktiviti

- Senarai ialah paparan utama. Kalendar ialah tambahan, bermula pada bulan program terdekat, dan di telefon hanya senarai dipaparkan.
- Tarikh penuh: "Ahad, 24 Januari 2027, 8.00 pagi hingga 5.00 petang".
- Program penuh menunjukkan "Sertai senarai menunggu".
- Program dalam talian memaparkan "Pautan dihantar melalui emel". Pautan sebenar hanya ada di halaman pendaftaran yang disahkan dan dalam emelnya.
- Borang pendaftaran berada di halaman program. Ralat membawa pengguna kembali ke borang itu.

### Artikel

- Badan artikel memakai Literata, 18px, tinggi baris 1.75.
- Nama penulis, tarikh, minit bacaan, kemudian isi, rujukan dan kitab berkaitan.
- Ayat al-Quran dan hadis dalam blok tersendiri: teks Arab, terjemahan, sumber.

### Tentang

Profil, tauliah, pendidikan dan karya Ustaz Johari. Tidak memaparkan nombor KP, tarikh lahir atau alamat rumah.

## 7. Borang dan mesej

- Label sentiasa kelihatan. Placeholder bukan pengganti label.
- Ralat muncul di bawah medan, disambungkan dengan `aria-describedby`. Fokus pergi ke ralat pertama dan nilai lain dikekalkan.
- Guna `type`, `inputmode` dan `autocomplete` yang betul: `email`, `tel`, `postal-code`, `name`.

| Keadaan | Teks |
|---|---|
| Troli kosong | Troli anda masih kosong. Lihat koleksi kitab. |
| Tiada hasil carian | Tiada kitab untuk "{carian}". Cuba judul atau nama lain. |
| Stok tidak cukup | Tinggal {n} naskhah. Sila ubah kuantiti. |
| Poskod salah | Masukkan poskod 5 digit. |
| Tiada program | Belum ada program baharu. Sertai WhatsApp untuk makluman. |
| 404 | Halaman tidak dijumpai. Cari kitab atau kembali ke laman utama. |
| 500 | Laman menghadapi masalah. Sila cuba sebentar lagi. |

## 8. Teks Arab

```blade
<p lang="ar" dir="rtl">سجود الحب</p>
```

- Tiada `letter-spacing`, huruf condong atau potong baris pada teks Arab.
- Saiz 1.5 kali teks rumi, tinggi baris 2.
- Untuk istilah Arab dalam ayat Melayu, guna `<bdi lang="ar">`.
- Penyemak kandungan melihat teks berbaris di telefon dan desktop sebelum terbit.

## 9. Aksesibiliti

Sasaran WCAG 2.2 AA.

- Semua fungsi boleh dicapai dengan papan kekunci, dan garis fokus sentiasa kelihatan.
- Pautan "Langkau ke kandungan" di awal halaman. Satu `h1` setiap halaman.
- Menu telefon: `aria-expanded`, tutup dengan Escape, fokus kembali ke butang.
- Perubahan troli diumumkan melalui `aria-live="polite"`.
- Hormati `prefers-reduced-motion`. Tiada karusel yang bergerak sendiri.
- Zum 200% tidak menyembunyikan kandungan.

## 10. Prestasi

| Ukuran di telefon | Sasaran |
|---|---|
| LCP | bawah 2.5 saat |
| INP | bawah 200 ms |
| CLS | bawah 0.1 |
| Gambar hero | bawah 150 KB |
| Kulit kitab dalam kad | bawah 60 KB |

- WebP dengan `srcset`, `width` dan `height`. Gambar di luar skrin pertama guna `loading="lazy"`, hero tidak.
- Potret asal ialah JPEG 960 x 1280 dan 1024 x 1280. Cukup untuk hero, tetapi jangan dibesarkan.
- Kulit kitab PDF mengandungi muka depan, tulang dan belakang. Potong muka depan sahaja untuk kad.

## 11. SEO

- Tajuk: `Sujud Sebuah Cinta | Muara Ilmu`. Penerangan unik bagi setiap halaman.
- URL kanonik, `sitemap.xml`, Open Graph dengan gambar 1200 x 630.
- JSON-LD: `Book` bersama `Product` dan `Offer` untuk kitab, `Event` untuk program, `Article` untuk artikel. Jangan letak `aggregateRating` tanpa ulasan sebenar.
- `noindex` untuk troli, checkout, status pesanan, admin dan staging.

## 12. Semakan sebelum siap

- [ ] 360px, 768px dan 1280px tanpa skrol mendatar
- [ ] Chrome Android, Safari iPhone, Chrome dan Safari desktop
- [ ] Checkout penuh dengan papan kekunci sahaja
- [ ] Setiap keadaan kad dan status pesanan dilihat dengan data ujian
- [ ] Judul panjang, dua harga dan teks Arab berbaris tidak merosakkan susun atur
- [ ] Tiada teks contoh, harga rekaan atau ulasan rekaan
