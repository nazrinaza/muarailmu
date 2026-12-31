<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Menunggu = 'menunggu';
    case Menghantar = 'menghantar';
    case Dihantar = 'dihantar';
    case Gagal = 'gagal';
    case Dilangkau = 'dilangkau'; // berhenti melanggan sebelum gilirannya
}
