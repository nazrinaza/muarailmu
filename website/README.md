# Laman Muara Ilmu

Kedai kitab, checkout SecurePay, program dan pendaftaran, artikel, dan panel admin. Laravel 13, Filament 5, Tailwind 4. Reka bentuk dan keputusan ada dalam [`../docs`](../docs/).

## Jalankan di komputer sendiri

Perlukan PHP 8.3+, Composer dan Node 22+.

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class=DemoSeeder
php artisan storage:link
npm install && npm run build
php artisan serve
```

- Kedai: <http://localhost:8000>
- Admin: <http://localhost:8000/admin>. Akaun dan kata laluan demo ada dalam `database/seeders/DemoSeeder.php`.

Stok, berat, kadar pos, program dan artikel dalam `DemoSeeder` ialah **rekaan**. Ia enggan berjalan di luar persekitaran tempatan.

Selagi `SECUREPAY_UID` kosong, bayaran pergi ke simulator tempatan. Emel ditulis ke `storage/logs/laravel.log` apabila `php artisan queue:work --stop-when-empty` dijalankan.

## Semak sebelum deploy

```bash
php artisan test
vendor/bin/pint --test
composer audit
```

Bina pakej untuk cPanel dengan `bin/pakej.sh staging`. Panduannya: [`../docs/staging-cpanel.md`](../docs/staging-cpanel.md).

Langkah deploy cPanel: [`../docs/backend.md`](../docs/backend.md), bahagian 11.
