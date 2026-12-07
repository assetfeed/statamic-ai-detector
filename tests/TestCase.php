<?php

namespace AssetFeed\StatamicAiDetector\Tests;

use AssetFeed\StatamicAiDetector\ServiceProvider;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = ServiceProvider::class;

    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('statamic.editions.pro', true);
        $app['config']->set('statamic-ai-detector.api_key', 'test-key-123');
        $app['config']->set('statamic-ai-detector.endpoint', 'https://api.example.test/checks');
    }
}
