<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ExhibitionDemo
{
    public const STUDENT = 'DEMO-FT-01';

    public const ADMIN = 'DEMO-FT-ADMIN';

    public const SESSION = 'unipath.exhibition';

    public static function installation(): bool
    {
        return app()->environment('local')
            && config('database.default') === 'mysql'
            && config('database.connections.mysql.database') === 'unipath_exhibition'
            && in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)
            && (int) config('database.connections.mysql.port') === 33511
            && config('session.driver') === 'file';
    }

    public static function marker(): string
    {
        return storage_path('app/private/unipath-exhibition.enabled');
    }

    public static function generation(): ?string
    {
        if (! self::installation() || ! is_file(self::marker())) {
            return null;
        }
        $key = trim((string) @file_get_contents(self::marker()));

        return preg_match('/^dx[a-f0-9]{12}_$/D', $key) ? $key : null;
    }

    // Stateless API image requests do not carry the portal's session.
    public static function mediaUrl(string $route, array|string $parameters): string
    {
        $params = (array) $parameters;
        if (request()->hasSession() && request()->session()->has(self::SESSION)) {
            $params['demo'] = 'public';
        }

        return route($route, $params);
    }

    public static function student(): User
    {
        abort_unless(self::generation() !== null && DB::connection()->getTablePrefix() === self::generation(), 404);

        return User::where('login_id', self::STUDENT)->where('role', 'student')->where('is_active', true)->firstOrFail();
    }

    // One connection for ORM, validation, Sanctum, route bindings and transactions.
    public static function within(string $generation, callable $work): mixed
    {
        $db = DB::connection();
        $target = $db->selectOne('SELECT DATABASE() db, @@port port');
        throw_unless(self::installation() && preg_match('/^dx[a-f0-9]{12}_$/D', $generation)
            && $db->getTablePrefix() === '' && $target->db === 'unipath_exhibition' && (int) $target->port === 33511,
            \RuntimeException::class, 'Koneksi demo tidak sesuai.');
        $root = config('filesystems.disks.local.root');
        $db->setTablePrefix($generation);
        config(['filesystems.disks.local.root' => storage_path('app/private/exhibition/'.$generation)]);
        Storage::forgetDisk('local');
        try {
            return $work();
        } finally {
            $db->setTablePrefix('');
            config(['filesystems.disks.local.root' => $root]);
            Storage::forgetDisk('local');
        }
    }
}
