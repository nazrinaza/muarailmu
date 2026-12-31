<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StagingGate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $securePay = fn (Request $request) => $request->is('securepay/*', 'dev/*');

        $middleware->append(StagingGate::class);
        $middleware->append(SecurityHeaders::class);
        // Gmail dan Yahoo menghantar POST berhenti langgan tanpa CSRF. Laluannya dilindungi tandatangan.
        $middleware->preventRequestForgery(except: ['securepay/*', 'dev/*', 'buletin/berhenti/*']);
        $middleware->trimStrings(except: [$securePay]);
        $middleware->convertEmptyStringsToNull(except: [$securePay]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {})->create();
