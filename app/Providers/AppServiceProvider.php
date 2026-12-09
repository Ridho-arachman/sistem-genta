<?php

namespace App\Providers;

use App\Models\Berita;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Pegawai;
use App\Models\PegawaiDapur;
use App\Models\ProgramPembinaan;
use App\Models\UnitOrganisasi;
use App\Policies\BeritaPolicy;
use App\Policies\CctvAnomalyReportPolicy;
use App\Policies\DapurPolicy;
use App\Policies\LaporanPolicy;
use App\Policies\PegawaiDapurPolicy;
use App\Policies\PegawaiPolicy;
use App\Policies\ProgramPembinaanPolicy;
use App\Policies\UnitOrganisasiPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    protected $policies = [
        Berita::class => BeritaPolicy::class,
        CctvAnomalyReport::class => CctvAnomalyReportPolicy::class,
        Dapur::class => DapurPolicy::class,
        Laporan::class => LaporanPolicy::class,
        Pegawai::class => PegawaiPolicy::class,
        PegawaiDapur::class => PegawaiDapurPolicy::class,
        ProgramPembinaan::class => ProgramPembinaanPolicy::class,
        UnitOrganisasi::class => UnitOrganisasiPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Komponen reusable khusus halaman admin: <x-admin-panel>, <x-admin-page-heading>, dst.
        Blade::anonymousComponentPath(resource_path('views/admin/components'), 'admin');

        // Komponen reusable khusus halaman pengawas: <x-pengawas::page-heading>, dst.
        Blade::anonymousComponentPath(resource_path('views/pengawas/components'), 'pengawas');

        // Komponen reusable khusus halaman kepala dapur: <x-kepala-dapur::page-heading>, dst.
        Blade::anonymousComponentPath(resource_path('views/kepala-dapur/components'), 'kepala-dapur');

        // Jaga N+1: larang lazy loading Eloquent di non-produksi agar deteksi
        // dini saat pengembangan, bukan di produksi. View yang membaca relasi
        // belum di-eager load akan melempar LazyLoadingViolationException.
        Model::preventLazyLoading(! app()->isProduction());

        $this->defineRateLimiters();
    }

    /**
     * Batas permintaan (rate limit) memakai cache store "database" — tanpa Redis.
     *
     * Guest dibatasi per IP dan per email (menahan penyerangan terdistribusi ke satu akun);
     * pengguna login dibatasi per user ID. Kunci menyertakan URI rute agar satu rute
     * tidak menghabiskan kuota rute lain.
     */
    private function defineRateLimiters(): void
    {
        RateLimiter::for('auth', function (Request $request) {
            $scope = $request->route()?->uri() ?? $request->path();

            if ($user = $request->user()) {
                return Limit::perMinute(5)->by('user:'.$user->getAuthIdentifier().':'.$scope);
            }

            return [
                Limit::perMinute(5)->by('ip:'.$request->ip().':'.$scope),
                Limit::perMinute(30)->by('email:'.Str::lower(trim((string) $request->input('email'))).':'.$scope),
            ];
        });

        RateLimiter::for('mobile', fn (Request $request) => Limit::perMinute(30)
            ->by('user:'.$request->user()?->getAuthIdentifier()));

        RateLimiter::for('web', fn (Request $request) => Limit::perMinute(60)
            ->by('user:'.($request->user()?->getAuthIdentifier() ?? $request->ip()).':'.($request->route()?->uri() ?? $request->path())));
    }
}
