# Dokumentasi Backend Muara Ilmu

Versi 1.3, 1 Januari 2027. Untuk pembangun. Keputusan produk ada dalam [website-spec.md](website-spec.md), dan paparan dalam [frontend.md](frontend.md).

Fasa 1 (kedai, checkout, bayaran, admin pesanan) dan Fasa 2 (program, pendaftaran, artikel) sudah dibina dalam [`website/`](../website/). Kod itu ialah rujukan muktamad; dokumen ini menerangkan sebabnya. Daripada Fasa 3, buletin sudah dibina. Tag, nota, pertanyaan dan laporan masih rancangan.

## 1. Teknologi

| Bahagian | Pilihan | Versi semasa (Dis 2026) | PHP minimum |
|---|---|---|---|
| Rangka kerja | Laravel | 13.49 | 8.3 |
| Panel admin | Filament | 5.12 | 8.2 |
| Komponen admin | Livewire (melalui Filament) | 4.4 | 8.1 |
| Pangkalan data | MySQL atau MariaDB dengan InnoDB | Ikut hosting | |

PHP 8.3 atau 8.4. `composer.json` dikunci pada 8.3 supaya pakej yang dipasang berjalan pada kedua-duanya. Laravel 13 tidak berjalan pada 8.2.

Peranan ialah satu lajur enum pada `users`, log audit ialah satu jadual dengan trait `Audited`, dan setiap kitab ada satu gambar. Pakej Spatie untuk peranan, log dan media tidak diperlukan bagi keperluan sekecil ini.

Satu aplikasi menyajikan laman awam, admin dan callback. Tiada API JSON awam kerana tiada aplikasi lain yang memerlukannya.

## 2. Struktur

```text
app/
  Actions/       PlaceOrder, ReserveStock, OrderStock, ConfirmPayment, CheckPayment, ExpireOrder, AdvanceOrder,
                 RegisterParticipant, FillSeats, ManageRegistration, RepeatEvent, ReviewArticle
  Console/       orders:settle, events:remind, staff:owner
  Contracts/     Payable: Order dan Registration dibayar melalui kod yang sama
  Enums/         OrderStatus, Region, Role, EventType, RegistrationStatus, ArticleStatus
  Filament/      Resource dan widget admin
  Http/          Controller nipis, CheckoutRequest, SecurityHeaders
  Mail/          OrderPaid, OrderShipped, RegistrationUpdate
  Models/
  Policies/      Siapa boleh buat apa
  Services/      SecurePay, ShippingCalculator, Cart
  Support/       Phone, ReferenceNumber, ArticleHtml
```

- Logik bisnes berada dalam `Actions`. Laman awam, admin dan cron memanggil kelas yang sama.
- `env()` hanya dalam `config/*.php`. Selepas `config:cache`, panggilan di tempat lain memulangkan `null`.
- Setiap model menyenaraikan `$fillable`. Jangan masukkan status, jumlah atau peranan yang datang daripada borang awam.

## 3. Laluan

| Kaedah | URL | Nama | Perlindungan |
|---|---|---|---|
| GET | `/` | `home` | |
| GET | `/kitab`, `/kitab/{book:slug}` | `books.index`, `books.show` | Kitab diterbitkan sahaja |
| GET | `/troli` | `cart.show` | Sesi |
| GET, POST | `/checkout` | `checkout.show`, `checkout.store` | CSRF, had 10 seminit |
| GET | `/pesanan/{order:number}` | `orders.show` | `signed` |
| GET | `/pesanan/{order:number}/bayar` | `orders.pay` | `signed` |
| GET | `/pesanan/{order:number}/resit`, `/pendaftaran/{registration:number}/resit` | `orders.receipt`, `registrations.receipt` | `signed`, had 20 seminit. PDF (Dompdf), hanya untuk bayaran yang sah |
| POST | `/securepay/callback` | `securepay.callback` | Checksum |
| POST | `/securepay/return` | `securepay.return` | Checksum |
| GET | `/aktiviti`, `/aktiviti/{event:slug}` | `events.index`, `events.show` | |
| POST | `/aktiviti/{event:slug}/daftar` | `events.register` | CSRF, had 5 seminit |
| GET | `/pendaftaran/{registration:number}` | `registrations.show` | `signed` |
| GET | `/pendaftaran/{registration:number}/bayar` | `registrations.pay` | `signed` |
| POST | `/pendaftaran/{registration:number}/batal` | `registrations.cancel` | `signed`, CSRF |
| GET | `/artikel/feed.xml`, `/sitemap.xml` | `articles.feed`, `sitemap` | |
| GET | `/artikel`, `/artikel/{article:slug}` | `articles.index`, `articles.show` | Sudah terbit sahaja |
| POST | `/hubungi` (rancangan) | `enquiries.store` | CSRF, had 5 seminit, honeypot |
| POST | `/buletin` | `newsletter.store` | CSRF, had 5 seminit, honeypot, satu emel pengesahan sejam bagi setiap alamat |
| GET, POST | `/buletin/sahkan` | `newsletter.confirm` | Tandatangan 7 hari. Emel dalam pautan disulitkan |
| GET, POST | `/buletin/berhenti/{contact}` | `newsletter.unsubscribe` | `signed`, tanpa CSRF (RFC 8058) |
| GET | `/buletin/pratonton/{newsletter}` | `newsletter.preview` | Pemilik, Editor |
| | `/admin` | Filament | Log masuk dan 2FA |

## 4. Pangkalan data

Semua jumlah wang ialah integer sen dengan akhiran `_sen`. Masa disimpan dan dipaparkan dalam `Asia/Kuala_Lumpur`, kerana Malaysia tiada perubahan waktu musim dan semua staf berada dalam satu zon.

### Kedai

| Jadual | Lajur |
|---|---|
| `books` | `id`, `title`, `title_ar`, `slug` unik, `isbn` unik nullable, `synopsis`, `author`, `pages`, `weight_g`, `price_west_sen`, `price_east_sen`, `stock`, `stock_reserved` lalai 0, `is_preorder`, `published_at`, `deleted_at` |
| `categories`, `book_category` | `name`, `slug` |
| `orders` | `id`, `number` unik, `contact_id`, `buyer_name`, `buyer_email`, `buyer_phone`, `address_line1`, `address_line2`, `postcode`, `city`, `state`, `region`, `delivery_method`, `subtotal_sen`, `shipping_sen`, `discount_sen`, `total_sen`, `status` indeks, `expires_at` indeks, `paid_at`, `courier`, `tracking_number` |
| `order_items` | `order_id`, `book_id`, `title`, `unit_price_sen`, `quantity` |
| `payments` | `payable_type`, `payable_id`, `reference`, `status`, `payload` JSON |
| `shipping_rates` | `region`, `max_weight_g`, `price_sen` |
| `coupons` | `code` unik, `type`, `value`, `starts_at`, `ends_at`, `max_uses`, `used` |

`order_items` menyalin judul dan harga, supaya resit lama tidak berubah apabila harga kitab berubah. `payments` milik pesanan atau pendaftaran program melalui hubungan polimorfik.

### Program, artikel dan CRM

| Jadual | Lajur |
|---|---|
| `events` | `title`, `slug` unik, `type`, `description`, `starts_at` indeks, `ends_at`, `speaker`, `poster_path`, `is_online`, `venue`, `address`, `online_url`, `takes_registration`, `capacity` nullable, `fee_sen` lalai 0, `registration_closes_at`, `series_id` nullable, `published_at`, `cancelled_at` |
| `registrations` | `number` unik, `event_id`, `contact_id`, `name`, `email`, `phone`, `total_sen`, `status`, `expires_at`, `paid_at`, `attended_at`, `reminded_at`, `staff_note` |
| `articles` | `title`, `slug` unik, `author`, `category`, `excerpt`, `cover_path`, `body` JSON, `references` JSON, `book_id`, `event_id`, `created_by`, `reviewer_id`, `review_note`, `status`, `published_at` indeks |
| `contacts` | `name` nullable (pelanggan buletin hanya memberi emel), `email` indeks, `phone` indeks, `marketing_consent_at`, `unsubscribed_at` |
| `newsletters` | `subject`, `preheader`, `body`, `status`, `created_by`, `started_at`, `finished_at`, `paused_until` |
| `newsletter_deliveries` | `newsletter_id` dan `contact_id` unik bersama, `status`, `attempts`, `attempted_at`, `error` |
| `tags`, `contact_tag` | `name` |
| `contact_notes` | `contact_id`, `user_id`, `body` |
| `enquiries` | `contact_id`, `type`, `message`, `status`, `assigned_to` |

- Emel ditukar kepada huruf kecil, dan telefon kepada format `+60...` sebelum disimpan. Padanan contact bergantung padanya.
- Jangan gabungkan dua contact secara automatik jika emel sepadan dengan seorang dan telefon dengan orang lain. Paparkan cadangan gabung kepada staf.
- Program berulang dijana sebagai baris berasingan dengan `series_id` sama, supaya satu minggu boleh dibatalkan sendiri.
- `online_url` tidak dipaparkan di halaman awam. Hantar melalui emel kepada yang berdaftar.
- Pendaftaran yang dibatalkan kekal sebagai rekod, jadi seorang peserta boleh ada lebih daripada satu baris bagi program yang sama. Satu pendaftaran **aktif** seorang dikuatkuasakan dalam `RegisterParticipant`.

### Pendaftaran program

- Baki tempat **dikira** daripada pendaftaran aktif, bukan disimpan sebagai angka. Baris program dikunci semasa mengira. Setiap transaksi mengunci program dahulu, kemudian pendaftaran, supaya tiada deadlock.
- Percuma: terus `disahkan`. Berbayar: `menunggu_bayaran` selama 30 minit. Penuh: `senarai_menunggu`.
- Apabila tempat kosong, `FillSeats` menaikkan orang seterusnya. Program berbayar memberi 24 jam untuk membayar (`waitlist_hours`), atau sehingga program bermula.
- Bayaran lewat diterima jika masih ada tempat. Jika tidak, atau jumlahnya salah, ia menjadi `perlu_semakan`.
- Membatalkan program menghantar emel kepada semua. Peserta yang sudah membayar menjadi `perlu_semakan` untuk dipulangkan wang.
- Emel yang sudah berdaftar tidak mendedahkan halaman pendaftarannya di skrin. Pautan dihantar ke emel itu, sekali setiap 10 minit.
- Peserta yang belum membayar boleh membatalkan sendiri sehingga 24 jam sebelum program (`Registration::cancelDeadline()`). Selepas itu mereka perlu menghubungi kedai.

### Artikel

- `body` ialah senarai blok: `teks`, `dalil`, `gambar`. Blok `dalil` wajib ada sumber.
- HTML dibersihkan oleh `ArticleHtml` semasa **dipaparkan**, dengan senarai tag yang dibenarkan sahaja.
- Draf, semakan, kemudian lulus. Penulis tidak boleh meluluskan artikel sendiri, kecuali pemilik. Editor perlu menarik balik artikel yang lulus sebelum menyuntingnya.
- `config/livewire.php` menaikkan `max_nesting_depth` kepada 40. Dengan nilai lalai 10, editor gagal apabila artikel mengandungi senarai.

### Buletin

- Melanggan melalui borang memerlukan pengesahan emel. Tiada apa-apa disimpan dalam `contacts` sebelum itu. Kotak persetujuan di checkout dan pendaftaran tidak memerlukan pengesahan kedua.
- Pautan sahkan dan berhenti hanya memaparkan butang `POST`, kerana penapis emel membuka pautan sendiri.
- `Contact::subscribed()` ialah satu-satunya syarat menerima buletin. Berhenti langgan terpakai kepada semua profil dengan emel yang sama.
- Editor menulis dan menghantar ujian kepada diri sendiri. Pemilik sahaja menghantar kepada pelanggan.
- `SendNewsletter::start()` membekukan senarai penerima. `newsletter:send` kemudian menghantar maksimum 10 seminit dan `NEWSLETTER_PER_HOUR` sejam, di luar queue supaya resit pembeli didahulukan. Had itu mesti di bawah had emel sejam hosting.
- Setiap penerima ditanda sebelum emelnya dihantar. Jika proses terputus, ia menjadi `gagal` dan tidak dihantar semula secara automatik.
- Tiga kegagalan berturut-turut menghentikan penghantaran 30 minit. Setiap alamat dicuba tiga kali, selang sejam.
- "Dihantar" bermaksud server emel menerimanya. Emel yang melantun kemudian tidak dikesan.
- `php artisan newsletter:import /home/NAMA/muarailmu-data/newsletter.csv` membawa masuk pelanggan landing page dengan tarikh persetujuan asal. Ia enggan berjalan di staging.

## 5. Checkout

`PlaceOrder` berjalan dalam satu transaksi:

1. Muat kitab daripada pangkalan data. Troli hanya menyimpan `book_id` dan kuantiti.
2. Tentukan wilayah daripada negeri. Sabah, Sarawak dan Labuan guna `price_east_sen`. Sahkan Labuan dengan pemilik.
3. Tahan stok. Jika satu kitab tidak cukup, batalkan semuanya dan beritahu kitab yang mana.
4. Kira pos, diskaun dan jumlah.
5. Cari atau cipta contact.
6. Cipta pesanan dan salinan item, dengan `expires_at` 30 minit dari sekarang.
7. Selepas transaksi selesai, bawa pelanggan ke `orders.pay`, yang menghantar borang ke SecurePay.

Nombor pesanan: `MI-` diikuti tarikh dan 6 aksara rawak, contohnya `MI-270115-K7Q2XM`. Jangan guna ID berturutan kerana ia mendedahkan jumlah jualan.

### Stok

- `ReserveStock` menggunakan satu `UPDATE` bersyarat: `stock_reserved` hanya naik jika `stock - stock_reserved` mencukupi. Dua checkout serentak tidak boleh mengambil naskhah yang sama.
- `orders.stock_state` ialah `ditahan`, `ditolak` atau `dilepas`. `OrderStock` menyemaknya sebelum mengubah stok, jadi stok tidak boleh ditolak atau dilepaskan dua kali.
- `ExpireOrder` mengunci pesanan dan menyemak statusnya semula, kerana callback boleh sampai dahulu.

## 6. SecurePay

Tetapan berada dalam `config/services.php` dan `.env`. Checkout ditutup sehingga UID, token dan checksum token diisi.

### Menghantar pelanggan ke halaman bayaran

`orders.pay` memaparkan borang yang dihantar oleh browser pelanggan ke `{SECUREPAY_URL}/payments`. Ini mengikut plugin WooCommerce rasmi SecurePay.

**Perlu ditanya kepada SecurePay:** borang itu mengandungi `token`, jadi pelanggan yang membuka kod sumber boleh melihatnya. `checksum_token` tidak pernah dihantar, dan tanpanya tiada sesiapa boleh menandatangani permintaan atau callback. Sahkan dengan SecurePay bahawa `token` selamat didedahkan begini.

### Menerima callback

- `securepay/*` dikecualikan daripada CSRF, `TrimStrings` dan `ConvertEmptyStringsToNull` (`bootstrap/app.php`). Dua middleware terakhir mengubah data yang ditandatangani.
- Checksum disemak dengan `hash_equals` sebelum apa-apa dibaca. Tanpa checksum token, semua callback ditolak.
- `ConfirmPayment` mengunci pesanan dan merekod setiap callback sekali sahaja. Hanya bayaran berjaya, tepat pada masanya dan sama jumlahnya menjadikan pesanan `dibayar`.
- Bayaran berjaya yang lewat atau berbeza jumlahnya menjadi `perlu_semakan`. Jika jumlah berbeza, stok kekal ditahan sehingga staf membuat keputusan.
- `token` dibuang sebelum payload disimpan. Emel dihantar melalui queue.
- Halaman `securepay/return` hanya memaparkan status. Ia tidak pernah menandakan pesanan sebagai dibayar.

### Simulator

Jika `SECUREPAY_UID` kosong dan `APP_ENV=local`, bayaran pergi ke simulator tempatan (`dev/payments`) yang menghantar callback bertandatangan. Laluan itu tidak wujud dalam persekitaran lain.

### Keputusan ujian

34 ujian automatik lulus pada SQLite (`php artisan test`); 31 yang asal turut lulus pada MySQL. Ujian serentak pada MySQL: 12 pembeli merebut 5 naskhah menghasilkan tepat 5 pesanan, dan 8 callback serentak merekod satu bayaran. Sandbox SecurePay sudah diuji sebahagiannya, lihat "Bayaran tertangguh".

| Keadaan | Jangkaan | Lulus |
|---|---|---|
| Callback sah dihantar dua kali | Dibayar sekali, stok ditolak sekali | Ya |
| Jumlah diubah tanpa checksum baharu | 403, tiada perubahan | Ya |
| Checksum sah tetapi jumlah berbeza | `perlu_semakan` | Ya |
| Gagal, kemudian berjaya | `dibayar` | Ya |
| Bayaran masuk selepas pesanan luput | `perlu_semakan`, stok tidak disentuh | Ya |
| Redirect berjaya, API kata belum dibayar | Status tidak berubah | Ya |
| Redirect berjaya, API sahkan dibayar | `dibayar` | Ya |
| Bayar semula selepas callback hilang | Bayaran asal direkod, tiada cubaan baharu | Ya |
| Buka pesanan tanpa tandatangan | 403 | Ya |
| Tempah melebihi baki stok | Ditolak | Ya |

### Masih perlu diuji di sandbox

- `params` bersarang. Kod sekarang menolak callback yang mengandungi array, jadi jangan hantar `params` sehingga format checksum disahkan.
- Medan jumlah apabila pelanggan menanggung yuran. Jadual rasmi menulis `transaction_amount`, tetapi contoh callback menulis `amount`.
- B2B1 dengan kod `99`: kelulusan boleh mengambil lebih 30 minit. Lumpuhkan B2B1 pada pelancaran, atau panjangkan tempoh tahan.
- Sama ada akaun anda menggunakan API v1 atau v2.

### Bayaran tertangguh

Setiap 10 minit, `orders:settle --check` menyemak pesanan dan pendaftaran `menunggu_bayaran` yang lebih lama daripada 10 minit melalui `GET /payments/status/{order_number}`. Lakukan semakan terakhir sebelum meluputkan pesanan. Respons status tiada checksum, jadi terima hanya daripada panggilan HTTPS yang dibuat server sendiri. `payment_status` di situ ialah boolean JSON; tukar kepada teks `'true'` sebelum memanggil `ConfirmPayment`.

**Diuji dengan sandbox v1 (30 Disember 2026, kunci awam plugin rasmi):** borang dan checksum diterima, butang Cancel kembali ke halaman pesanan, bayaran yang dibatalkan di simulator bank FPX kembali melalui `/securepay/return` dengan checksum sah dan tidak mengubah status pesanan, dan nombor pesanan yang sama boleh dibayar semula dengan rujukan baharu. Bayaran berjaya di simulator bank FPX dilaporkan oleh API status sebagai `true`.

**API status hanya melaporkan cubaan terakhir.** Selepas bayaran berjaya, membuka cubaan kedua sahaja menjadikan `payment_status` `false` semula, dan SecurePay masih menerima bayaran kali kedua untuk nombor pesanan yang sama. Oleh itu `CheckPayment` bertanya kepada API sebelum setiap cubaan baharu dibuka. Jika API gagal, cubaan baharu tidak dibuka. Ia juga dipanggil apabila pembeli kembali daripada SecurePay dan oleh `orders:settle`.

Disahkan hujung ke hujung di sandbox: selepas bayaran berjaya, pesanan menjadi `dibayar` sebaik sahaja pembeli kembali, satu bayaran direkod dan stok ditolak sekali, tanpa callback.

**Belum diuji:** callback daripada server SecurePay, kerana ia memerlukan alamat awam.

## 7. Admin Filament

| Resource | Fungsi utama | Peranan |
|---|---|---|
| Kitab | Harga dua wilayah, stok, gambar, terbit | Pemilik, Pengurus kedai |
| Pesanan | Tapis status, cetak slip, isi penjejakan, semak `perlu_semakan` | Pemilik, Pengurus kedai |
| Program | Jadual, siri, had, eksport peserta, kehadiran | Pemilik, Penyelaras |
| Artikel | Draf, semakan, jadual terbit | Pemilik, Editor |
| Buletin | Tulis, pratonton, ujian. Hantar, hentikan dan sambung: Pemilik sahaja | Pemilik, Editor |
| Contact | Sejarah pembelian dan jumlah program. Tag, nota dan gabung: Fasa 3 | Pemilik, Pengurus kedai, Penyelaras |
| Pertanyaan (Fasa 3) | Tugas dan status jemputan ceramah | Pemilik, Penyelaras |
| Pengguna, Tetapan | Peranan, kadar pos | Pemilik |

- Setiap model ada Policy. Menyembunyikan menu sahaja tidak menghalang akses melalui URL.
- `User` melaksanakan `FilamentUser::canAccessPanel()`. Pelanggan tidak menjadi `User`.
- Tiada butang "tandakan dibayar" biasa. Pelarasan manual memerlukan sebab dan masuk log audit.
- Pesanan dan bayaran tidak boleh dipadam.
- Eksport CSV: tambah `'` pada nilai yang bermula dengan `=`, `+`, `-` atau `@`, supaya Excel tidak menjalankannya sebagai formula.

## 8. Jadual dan queue

| Kerja | Kekerapan |
|---|---|
| Luputkan pesanan dan pendaftaran (`orders:settle`) | Setiap minit |
| Semak bayaran tertangguh (`orders:settle --check`) | Setiap 10 minit |
| Queue emel | Setiap minit |
| Buletin (`newsletter:send`) | Setiap minit, selepas queue |
| Peringatan program hari ini dan esok (`events:remind`) | Setiap hari, 9 pagi |
| Terbit artikel | Tiada kerja: tapis `published_at <= now()` |
| Backup | Tetapkan dalam cPanel. Belum ada dalam aplikasi |

Satu cron cPanel, setiap minit. Tukar laluan PHP mengikut hosting:

```text
* * * * * /usr/local/bin/php /home/NAMA/muarailmu/artisan schedule:run >> /dev/null 2>&1
```

## 9. Keselamatan

- 2FA wajib untuk admin, kata laluan minimum 12 aksara, had cubaan log masuk.
- `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dan `.env` di luar `public_html`.
- Isi artikel dibersihkan dengan senarai tag yang dibenarkan sebelum `{!! !!}`. Semua yang lain guna `{{ }}`.
- Muat naik: jpg, png dan webp sahaja, maksimum 5 MB. Tiada SVG daripada pengguna.
- Jangan log alamat, telefon, token atau payload penuh.
- Header asas dihantar oleh `SecurityHeaders`. Belum ada HSTS dan `script-src`: aktifkan HSTS selepas HTTPS stabil, dan uji CSP penuh dalam mod *report-only* kerana Filament menggunakan skrip sebaris.
- `composer audit` sebelum setiap deploy.
- Tetapkan tempoh simpan data, dan cara pelanggan meminta salinan atau pemadaman.

## 10. Persekitaran

```dotenv
APP_NAME="Muara Ilmu"
APP_ENV=production
APP_DEBUG=false
APP_KEY=
APP_URL=https://muarailmu.com
APP_LOCALE=ms

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=

SECUREPAY_URL=https://sandbox.securepay.my/api/v1
SECUREPAY_UID=
SECUREPAY_TOKEN=
SECUREPAY_CHECKSUM_TOKEN=
```

Nilai rahsia hanya berada dalam `.env` di server. Repositori menyimpan `.env.example` yang kosong.

## 11. Deploy ke cPanel

**Staging:** ikut [staging-cpanel.md](staging-cpanel.md). `bin/pakej.sh staging` membina zip yang lengkap dengan `vendor` dan aset, jadi Composer dan Node tidak diperlukan di server. `bin/pakej.sh produksi` membina zip untuk laman sebenar.

`php artisan app:install` menyemak tetapan server, memigrasi, membuat pautan storage dan mengisi cache. Ia enggan berjalan jika staging menuju ke SecurePay sebenar. Dalam `APP_ENV=staging`, `StagingGate` mengunci setiap halaman kecuali `/securepay/*` dan `/up`. Gambar dalam `/storage` dan fail aset dihantar terus oleh server web, jadi ia tidak berkunci.

Langkah manual untuk produksi:

1. Tetapkan PHP 8.3 atau 8.4 dalam MultiPHP Manager, termasuk untuk cron.
2. Letak projek di `/home/NAMA/muarailmu`, di luar `public_html`.
3. Halakan document root ke `muarailmu/public`. Jika domain utama tidak boleh diubah, minta hosting, atau jadikan `public_html` symlink ke folder itu.
4. Bina aset di komputer sendiri dengan `npm run build`, kemudian muat naik `public/build`.
5. Backup pangkalan data, kemudian jalankan melalui SSH:

```bash
php artisan down
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

Kali pertama sahaja, jalankan juga `php artisan key:generate`, `php artisan storage:link`, `php artisan db:seed` (katalog kitab, stok 0) dan `php artisan staff:owner EMEL NAMA`.

Callback yang sampai semasa `down` menerima ralat 503. Semakan bayaran tertangguh akan mengesannya selepas laman hidup semula.

## 12. Sebelum lancar

- [ ] Ujian checkout penuh di sandbox: berjaya, gagal, ditutup separuh jalan, callback lewat
- [x] Ujian stok serentak pada MySQL, bukan SQLite
- [x] Ujian tempat serentak pada MySQL: 20 pendaftaran untuk 5 tempat memberi 5 disahkan dan 15 menunggu
- [ ] Pendaftaran berbayar diuji di sandbox SecurePay
- [x] Setiap peranan cuba buka URL yang tidak dibenarkan
- [ ] Dasar jualan, privasi, penghantaran dan pemulangan disemak pemilik
- [ ] Kadar pos, berat, stok dan harga sebenar dimasukkan
- [ ] Emel sampai ke Gmail dan Yahoo, bukan spam
- [ ] Backup dipulihkan sekali
- [ ] Satu bayaran sebenar bernilai kecil selepas bertukar ke produksi, kemudian bayaran balik
