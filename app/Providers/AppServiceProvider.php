<?php

namespace App\Providers;

use App\Adapters\LaravelMailAdapter;
use App\Adapters\MailAdapterInterface;
use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Repositories\OTPRepositoryInterface;
use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Repositories\NotificationRepository;
use App\Repositories\OTPRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ShipmentRepository;
use App\Repositories\UserRepository;
use App\Services\OTPService;
use App\Services\TokenService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(PaymentRepositoryInterface::class, PaymentRepository::class);
        $this->app->bind(ShipmentRepositoryInterface::class, ShipmentRepository::class);
        $this->app->bind(OTPRepositoryInterface::class, OTPRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);
        $this->app->bind(MailAdapterInterface::class, LaravelMailAdapter::class);
        $this->app->singleton(TokenService::class);
        $this->app->singleton(OTPService::class);
    }

    
    public function boot(): void
    {
    }
}
