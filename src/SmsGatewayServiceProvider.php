<?php

namespace CmsTechno\SmsGateway;

use CmsTechno\SmsGateway\Notifications\SmsGatewayChannel;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;

class SmsGatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sms-gateway.php', 'sms-gateway');

        $this->app->singleton(SmsGateway::class, fn ($app): SmsGateway => new SmsGateway((array) $app['config']->get('sms-gateway', [])));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/sms-gateway.php' => $this->app->configPath('sms-gateway.php')], 'sms-gateway-config');

        // The ready-made delivery report route, only when a path is set.
        $this->loadRoutesFrom(__DIR__.'/../routes/webhook.php');

        // via() may return 'smsGateway' as well as SmsGatewayChannel::class.
        Notification::resolved(function (ChannelManager $channels): void {
            $channels->extend('smsGateway', fn ($app) => $app->make(SmsGatewayChannel::class));
        });
    }
}
