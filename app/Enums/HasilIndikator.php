<?php

namespace App\Enums;

enum HasilIndikator: string
{
    case SesuaiStandar = 'diperiksa';
    case PerluPerbaikan = 'temuan_sedang';
    case TemuanKritis = 'temuan_kritis';
}
