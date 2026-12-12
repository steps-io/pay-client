<?php

namespace Bytelayer\PayClient;

use Bytelayer\PayClient\Http\Middleware\VerifyPayWebhook;
use Illuminate\Support\ServiceProvider;

class PayClientServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pay.php', 'pay');

        // Not singletons: multi-tenant apps may change the config between tenants.
        $this->app->bind(PayClient::class, function ($app) {
            $config = $app['config']['pay'];

            return new PayClient(
                (string) $config['base_url'],
                (string) $config['key'],
                (string) $config['secret'],
                (int) $config['timeout']
            );
        });

        $this->app->bind(WebhookVerifier::class, function ($app) {
            return new WebhookVerifier((string) $app['config']['pay']['secret']);
        });
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/pay.php' => $this->app->configPath('pay.php')], 'pay-config');
        $this->app['router']->aliasMiddleware('pay.webhook', VerifyPayWebhook::class);
    }
}
