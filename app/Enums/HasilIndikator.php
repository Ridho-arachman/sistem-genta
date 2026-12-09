<?php

namespace App\Enums;

enum HasilIndikator: string
{
    case SesuaiStandar = 'sesuai_standar';
    case PerluPerbaikan = 'perlu_perbaikan';
    case TemuanKritis = 'temuan_kritis';
}
