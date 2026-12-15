<?php

namespace App\Providers;

use App\Models\Ekstrakurikuler;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Tagihan;
use App\Policies\EkstrakurikulerPolicy;
use App\Policies\PembayaranPolicy;
use App\Policies\PendaftaranPolicy;
use App\Policies\PengumumanPolicy;
use App\Policies\TagihanPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
        Gate::policy(Ekstrakurikuler::class, EkstrakurikulerPolicy::class);
        Gate::policy(Pendaftaran::class, PendaftaranPolicy::class);
        Gate::policy(Pengumuman::class, PengumumanPolicy::class);
        Gate::policy(Tagihan::class, TagihanPolicy::class);
        Gate::policy(Pembayaran::class, PembayaranPolicy::class);
    }
}
