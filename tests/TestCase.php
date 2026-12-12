<?php

namespace Bytelayer\PayClient\Tests;

use Bytelayer\PayClient\PayClientServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [PayClientServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('pay.base_url', 'https://pay.test/');
        $app['config']->set('pay.key', 'pk_1');
        $app['config']->set('pay.secret', 's3cret');
    }

    protected function payment(array $override = []): array
    {
        return array_merge([
            'id' => '0199-uuid', 'status' => 'pending', 'merchant' => 'tenant-1', 'reference' => '9', 'amount' => '150.50',
            'amount_cents' => 15050, 'currency' => 'EGP', 'method' => null, 'checkout_url' => 'https://checkout.test/x',
            'metadata' => null, 'paid_at' => null,
        ], $override);
    }
}
