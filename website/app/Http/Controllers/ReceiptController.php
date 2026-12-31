<?php

namespace App\Http\Controllers;

use App\Contracts\Payable;
use App\Models\Order;
use App\Models\Registration;
use App\Services\ReceiptPdf;
use Illuminate\Http\Response;

final class ReceiptController extends Controller
{
    public function __construct(private ReceiptPdf $pdf) {}

    public function order(Order $order): Response
    {
        return $this->download($order);
    }

    public function registration(Registration $registration): Response
    {
        return $this->download($registration);
    }

    private function download(Payable $payable): Response
    {
        abort_unless($payable->hasReceipt(), 404);

        return response($this->pdf->render($payable), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"Resit-{$payable->number}.pdf\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
