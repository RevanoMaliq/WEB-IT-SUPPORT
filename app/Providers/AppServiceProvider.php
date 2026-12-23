<?php

namespace App\Providers;

use App\Models\User;
use App\Services\VaultCipher;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(VaultCipher::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('components.pagination');

        // Pesan "gagal upload" menyebut batas sebenarnya dari server
        \Illuminate\Support\Facades\Validator::replacer('uploaded', fn ($message) => str_replace(':max', human_kb(upload_limit_kb()), $message));

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Hak akses (role)
        Gate::define('manage', fn (User $u) => $u->canManage());          // tambah/ubah/hapus data
        Gate::define('admin', fn (User $u) => $u->isAdmin());              // pengaturan, pengguna, audit, sampah
        Gate::define('view-sensitive', fn (User $u) => $u->canManage());   // vault, konfigurasi, backup

        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) ($r->input('email') ?: 'user-'.$r->user()?->id)).'|'.$r->ip()));
        RateLimiter::for('tickets', fn (Request $r) => Limit::perMinutes(10, 15)->by($r->ip())); // longgar: kantor cabang bisa berbagi 1 IP (NAT/VPN)
        RateLimiter::for('ticket-lookup', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('vault', fn (Request $r) => Limit::perMinute(30)->by(optional($r->user())->id ?: $r->ip()));
    }
}
