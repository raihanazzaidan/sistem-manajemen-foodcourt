<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Services\IpaymuService;
use App\Services\MidtransQrisService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function ($app): PaymentGateway {
            $gateway = strtolower(trim((string) config('services.payment_gateway', 'midtrans')));

            return match ($gateway) {
                'ipaymu' => $app->make(IpaymuService::class),
                default => $app->make(MidtransQrisService::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
