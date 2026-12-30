<?php

namespace App\Providers;

use App\Services\Cart;
use App\Services\SecurePay;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Cart::class);

        $this->app->singleton(SecurePay::class, function (): SecurePay {
            $config = config('services.securepay');

            // Simulator: hanya di komputer pembangun, dan hanya apabila tiada kunci sebenar.
            if (app()->isLocal() && blank($config['uid'])) {
                return new SecurePay(url('/dev'), 'simulasi', 'simulasi', 'simulasi');
            }

            return new SecurePay(
                (string) $config['url'],
                (string) $config['uid'],
                (string) $config['token'],
                (string) $config['checksum_token'],
            );
        });
    }

    public function boot(): void
    {
        $live = app()->environment('production', 'staging');
        Model::preventLazyLoading(! $live);

        if ($live) {
            URL::forceScheme('https');
        }
    }
}
