<?php

namespace App\Console\Commands;

use App\Models\Contact;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Throwable;

/** Selamat dijalankan berulang kali. Tarikh persetujuan asal dikekalkan. */
final class ImportSubscribers extends Command
{
    protected $signature = 'newsletter:import {file : Laluan penuh ke newsletter.csv daripada landing page}';

    protected $description = 'Bawa masuk pelanggan landing page ke dalam senarai pelanggan';

    public function handle(): int
    {
        // Staging menghantar emel sebenar, jadi emel orang ramai tidak boleh berada di sana.
        if (app()->environment('staging')) {
            $this->error('Pelanggan sebenar tidak boleh dibawa masuk ke staging.');

            return self::FAILURE;
        }

        $path = $this->argument('file');

        if (! is_file($path) || ! ($file = fopen($path, 'r'))) {
            $this->error('Fail tidak dijumpai atau tidak boleh dibaca.');

            return self::FAILURE;
        }

        $added = $skipped = 0;

        while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
            $email = mb_strtolower(trim((string) ($row[0] ?? '')));

            if ($email === 'emel' || $email === '') {
                continue;
            }

            try {
                $date = Carbon::createFromFormat('Y-m-d H:i:s', $row[1] ?? '', 'Asia/Kuala_Lumpur')->setTimezone(config('app.timezone'));
            } catch (Throwable) {
                $date = null; // tanpa tarikh persetujuan, tiada bukti ia pernah diberi
            }

            $contact = Contact::where('email', $email)->first();

            if (! $date || $contact?->isSubscribed() || $contact?->unsubscribed_at || Validator::make(['e' => $email], ['e' => 'email:rfc|max:150'])->fails()) {
                $skipped++;

                continue;
            }

            ($contact ?? Contact::create(['email' => $email]))->subscribe($date);
            $added++;
        }

        fclose($file);
        $this->info("Siap. {$added} dibawa masuk, {$skipped} dilangkau.");

        return self::SUCCESS;
    }
}
