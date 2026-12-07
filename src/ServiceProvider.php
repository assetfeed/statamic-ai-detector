<?php

namespace AssetFeed\StatamicAiDetector;

use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    protected $scripts = [
        __DIR__.'/../resources/dist/js/addon.js',
    ];

    protected $routes = [
        'cp' => __DIR__.'/../routes/cp.php',
    ];
}
