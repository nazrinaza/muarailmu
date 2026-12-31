<?php

namespace App\Console\Commands;

use App\Actions\SendNewsletter;
use Illuminate\Console\Command;

final class SendNewsletters extends Command
{
    protected $signature = 'newsletter:send';

    protected $description = 'Hantar kumpulan emel buletin yang seterusnya, dalam had setiap jam';

    public function handle(SendNewsletter $sender): int
    {
        $sender->run();

        return self::SUCCESS;
    }
}
