<?php

namespace App\Filament\Support;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Services\SecurePay;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ParticipantCsv
{
    public static function download(Event $event): StreamedResponse
    {
        return response()->streamDownload(function () use ($event): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // supaya Excel membaca UTF-8
            $put = fn (array $row) => fputcsv($out, array_map(self::safe(...), $row), escape: '');

            $put(['Nombor', 'Nama', 'Emel', 'Telefon', 'Status', 'Yuran', 'Didaftar', 'Hadir']);
            $event->registrations()->whereIn('status', RegistrationStatus::active())->orderBy('name')->each(fn (Registration $row) => $put([
                $row->number, $row->name, $row->email, $row->phone, $row->status->getLabel(), SecurePay::toRinggit($row->total_sen),
                $row->created_at->format('Y-m-d H:i'), $row->attended_at?->format('Y-m-d H:i') ?? '',
            ]));

            fclose($out);
        }, "peserta-{$event->slug}.csv", ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** Excel menjalankan sel yang bermula dengan simbol ini sebagai formula. */
    public static function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : $value;
    }
}
