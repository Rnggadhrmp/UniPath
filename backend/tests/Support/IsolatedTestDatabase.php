<?php

namespace Tests\Support;

use Illuminate\Foundation\Application;
use PDO;
use RuntimeException;

final class IsolatedTestDatabase
{
    public static function rejectCachedConfiguration(Application $app): void
    {
        if ($app->configurationIsCached()) {
            throw new RuntimeException('Testing blocked: Laravel config cache is active. Point APP_CONFIG_CACHE to a nonexistent test-only path.');
        }
    }

    public static function enforce(Application $app): void
    {
        self::rejectCachedConfiguration($app);

        $config = $app->make('config');
        $sqlite = $config->get('database.connections.sqlite');

        if ($app->make('config_loaded_from_cache') ||
            ! $app->environment('testing') ||
            $config->get('app.env') !== 'testing' ||
            $config->get('database.default') !== 'sqlite' ||
            ! is_array($sqlite) ||
            ($sqlite['driver'] ?? null) !== 'sqlite' ||
            ($sqlite['database'] ?? null) !== ':memory:' ||
            ! in_array($sqlite['url'] ?? null, [null, ''], true) ||
            isset($sqlite['read']) ||
            isset($sqlite['write']) ||
            ! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('Testing blocked: the effective connection must be SQLite :memory: in APP_ENV=testing, without DB_URL or read/write overrides.');
        }

        if ($config->get('session.driver') !== 'array' ||
            $config->get('cache.default') !== 'array' ||
            $config->get('queue.default') !== 'sync' ||
            $config->get('app.maintenance.driver') !== 'file') {
            throw new RuntimeException('Testing blocked: use array sessions/cache, sync queue, and file maintenance.');
        }

        $config->set('database.connections', ['sqlite' => $sqlite]);
        $config->set('database.redis', []);
    }
}
