<?php

namespace Tests\Unit\Support;

use App\Support\Security\WindowsDirectoryAclGuard;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class WindowsDirectoryAclGuardTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'unipath-acl-test-'.bin2hex(random_bytes(6));
        mkdir($this->directory, 0700, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }

        parent::tearDown();
    }

    public function test_private_user_system_and_administrator_access_is_accepted(): void
    {
        $guard = new WindowsDirectoryAclGuard(fn (): array => [
            $this->rule('S-1-5-21-100-200-300-1000', 2032127, false),
            $this->rule('S-1-5-18', 2032127, true),
            $this->rule('S-1-5-32-544', 2032127, true),
        ]);

        $guard->assertRestricted($this->directory);

        $this->assertTrue(true);
    }

    public function test_everyone_read_access_is_rejected(): void
    {
        $guard = new WindowsDirectoryAclGuard(fn (): array => [
            $this->rule('S-1-1-0', 1, false),
        ]);

        $this->expectException(RuntimeException::class);
        $guard->assertRestricted($this->directory);
    }

    public function test_inherited_authenticated_users_read_access_is_rejected(): void
    {
        $guard = new WindowsDirectoryAclGuard(fn (): array => [
            $this->rule('S-1-5-11', 131209, true),
        ]);

        $this->expectException(RuntimeException::class);
        $guard->assertRestricted($this->directory);
    }

    public function test_broad_principal_write_access_is_also_rejected(): void
    {
        $guard = new WindowsDirectoryAclGuard(fn (): array => [
            $this->rule('S-1-5-32-545', 2, false),
        ]);

        $this->expectException(RuntimeException::class);
        $guard->assertRestricted($this->directory);
    }

    public function test_acl_process_failure_fails_closed(): void
    {
        $guard = new WindowsDirectoryAclGuard(static function (): array {
            throw new RuntimeException('simulated subprocess failure');
        });

        $this->expectException(RuntimeException::class);
        $guard->assertRestricted($this->directory);
    }

    public function test_malformed_acl_result_fails_closed(): void
    {
        $guard = new WindowsDirectoryAclGuard(fn (): array => [['sid' => 'S-1-1-0']]);

        $this->expectException(RuntimeException::class);
        $guard->assertRestricted($this->directory);
    }

    /** @return array{sid: string, access: string, rights: int, inherited: bool} */
    private function rule(string $sid, int $rights, bool $inherited, string $access = 'Allow'): array
    {
        return compact('sid', 'access', 'rights', 'inherited');
    }
}
