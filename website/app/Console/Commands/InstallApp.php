<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Selamat dijalankan berulang kali: kali pertama, dan selepas setiap kemas kini. */
final class InstallApp extends Command
{
    protected $signature = 'app:install {--check : Semak tetapan sahaja, tanpa mengubah apa-apa}';

    protected $description = 'Semak tetapan server, kemudian pasang atau kemas kini laman';

    public function handle(): int
    {
        // Tetapan yang dicache daripada pemasangan lama akan menyembunyikan .env baharu.
        if (app()->configurationIsCached() && ! $this->option('check')) {
            $this->callSilently('config:clear');
            $this->warn('Cache tetapan lama dibuang. Jalankan arahan yang sama sekali lagi.');

            return self::FAILURE;
        }

        if (! $this->check()) {
            $this->newLine();
            $this->error('Betulkan perkara bertanda GAGAL, kemudian jalankan semula. Tiada apa-apa yang diubah.');

            return self::FAILURE;
        }

        if ($this->option('check')) {
            return self::SUCCESS;
        }

        if (blank(config('app.key'))) {
            $this->call('key:generate', ['--force' => true]);
        }

        $this->call('migrate', ['--force' => true]);

        if (! file_exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        $this->call('optimize');
        $this->info('Siap.');

        return self::SUCCESS;
    }

    private function check(): bool
    {
        $live = app()->environment('production', 'staging');
        $securePay = config('services.securepay');
        $sandbox = parse_url((string) $securePay['url'], PHP_URL_HOST) === 'sandbox.securepay.my';
        $missing = array_filter(['ctype', 'curl', 'dom', 'fileinfo', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'tokenizer', 'xml', 'zip'], fn (string $name) => ! extension_loaded($name));

        // [perkara, lulus, apa yang perlu dibuat, wajib]
        $checks = [
            ['Versi PHP '.PHP_VERSION, version_compare(PHP_VERSION, '8.3.0', '>='), 'Pilih PHP 8.3 atau 8.4.', true],
            ['Sambungan PHP', $missing === [], 'Hidupkan: '.implode(', ', $missing), true],
            ['proc_open untuk cron', function_exists('proc_open'), 'Minta hosting membenarkan proc_open. Tanpanya emel dan semakan bayaran tidak berjalan.', true],
            ['Fail .env', file_exists(base_path('.env')), 'Salin .env.staging.example kepada .env.', true],
            ['Folder storage boleh ditulis', is_writable(storage_path('logs')) && is_writable(base_path('bootstrap/cache')), 'Tetapkan kebenaran folder kepada 755.', true],
            ['Pautan storage', file_exists(public_path('storage')) || function_exists('symlink'), 'Minta hosting membenarkan symlink.', true],
            ['Pangkalan data', $this->connects(), 'Semak DB_DATABASE, DB_USERNAME dan DB_PASSWORD.', true],
            ['APP_ENV sepadan dengan alamat', $live || self::isLocalAddress(), 'Tetapkan APP_ENV=staging. Jangan guna .env dari komputer pembangunan.', true],
            ['APP_DEBUG dimatikan', ! $live || ! config('app.debug'), 'Tetapkan APP_DEBUG=false.', true],
            ['APP_URL menggunakan https', ! $live || Str::startsWith((string) config('app.url'), 'https://'), 'Tetapkan APP_URL kepada alamat penuh laman ini.', true],
            ['Kata laluan staging', ! app()->environment('staging') || (filled(config('shop.staging.user')) && strlen((string) config('shop.staging.password')) >= 10), 'Isi STAGING_USER dan STAGING_PASSWORD (minimum 10 aksara).', true],
            ['Staging menggunakan sandbox', ! app()->environment('staging') || $sandbox, 'Tetapkan SECUREPAY_URL kepada alamat sandbox. Staging tidak boleh menerima wang sebenar.', true],
            ['Produksi menggunakan SecurePay sebenar', ! app()->isProduction() || ! $sandbox, 'SECUREPAY_URL masih menuju ke sandbox.', false],
            ['Kunci SecurePay', filled($securePay['uid']) && filled($securePay['token']) && filled($securePay['checksum_token']), 'Bayaran ditutup sehingga tiga kunci SECUREPAY diisi.', false],
            ['Emel melalui SMTP', config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host')) && filled(config('mail.from.address')), 'Emel tidak akan sampai selagi MAIL_MAILER, MAIL_HOST dan MAIL_FROM_ADDRESS tidak lengkap.', false],
        ];

        $ok = true;

        foreach ($checks as [$name, $passed, $fix, $required]) {
            $this->line(match (true) {
                $passed => "  <info>OK</info>     {$name}",
                $required => "  <error>GAGAL</error>  {$name}: {$fix}",
                default => "  <comment>AWAS</comment>   {$name}: {$fix}",
            });
            $ok = $ok && ($passed || ! $required);
        }

        return $ok;
    }

    public static function isLocalAddress(): bool
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        return in_array($host, ['localhost', '127.0.0.1'], true) || Str::endsWith($host, ['.localhost', '.test']);
    }

    private function connects(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false; // mesej asal boleh mengandungi nama pengguna pangkalan data
        }
    }
}
