<?php

namespace App\Services;

use App\Contracts\Payable;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

final class ReceiptPdf
{
    /** Kandungan fail PDF. Panggil hanya jika $payable->hasReceipt(). */
    public function render(Payable $payable): string
    {
        // Dompdf menyimpan ukuran font di sini pada penggunaan pertama.
        File::ensureDirectoryExists($fonts = storage_path('app/private/dompdf'));

        $pdf = new Dompdf(new Options([
            'chroot' => [resource_path('fonts'), public_path('images')],
            'fontDir' => $fonts,
            'fontCache' => $fonts,
            'tempDir' => $fonts,
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isFontSubsettingEnabled' => true,
        ]));

        $pdf->setPaper('A4');
        $pdf->loadHtml(view('pdf.receipt', [
            'payable' => $payable,
            'payment' => $payable->payments()->where('successful', true)->latest('id')->first(),
        ])->render(), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }
}
