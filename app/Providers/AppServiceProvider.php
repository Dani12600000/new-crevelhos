<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Formulários do site (sugestões, memórias, pedidos de remoção): no máximo
        // 30 envios por hora a partir do mesmo IP. É generoso de propósito: numa
        // tarde no café várias pessoas podem estar na mesma rede. O IP só fica na
        // cache, nunca na base de dados.
        RateLimiter::for('contributos', fn (Request $request) => Limit::perHour(30)
            ->by($request->ip())
            ->response(fn () => back()->withInput()->withErrors([
                'contributo' => 'Recebemos muitos envios a partir desta ligação na última hora. Tente outra vez mais tarde, por favor.',
            ])));
    }
}
