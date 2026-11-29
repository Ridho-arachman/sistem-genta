<?php

namespace App\Enums;

enum LaporanStatus: string
{
    case Diperiksa = 'diperiksa';
    case Temuan = 'temuan';
    case TindakLanjut = 'tindak lanjut';
    case Selesai = 'selesai';
}
