<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests;

    /**
     * Folder view per peran untuk halaman yang dipakai admin & pimpinan:
     * pimpinan memakai folder resources/views/pimpinan/, peran lain folder admin
     * (kepala dapur hanya fallback daftar multi-dapur di DapurController::index).
     */
    protected function roleViewFolder(): string
    {
        return auth()->user()->isPimpinan() ? 'pimpinan' : 'admin';
    }
}
