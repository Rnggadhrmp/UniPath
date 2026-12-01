<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\IsolatedTestDatabase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = require dirname(__DIR__).'/bootstrap/app.php';

        IsolatedTestDatabase::rejectCachedConfiguration($app);

        $this->traitsUsedByTest = class_uses_recursive(static::class);
        $app->afterBootstrapping(LoadConfiguration::class, IsolatedTestDatabase::enforce(...));
        $app->make(Kernel::class)->bootstrap();

        IsolatedTestDatabase::enforce($app);

        return $app;
    }
}
