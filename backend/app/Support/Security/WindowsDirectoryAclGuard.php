<?php

namespace App\Support\Security;

use Symfony\Component\Process\Process;
use Throwable;

class WindowsDirectoryAclGuard
{
    private const READ_ACCESS_MASK = 1 | 8 | 128 | 131072;

    private const WRITE_ACCESS_MASK = 2 | 4 | 16 | 64 | 256 | 65536 | 262144 | 524288;

    /** @var list<string> */
    private const BROAD_PRINCIPAL_SIDS = [
        'S-1-1-0',       // Everyone
        'S-1-5-2',       // Network
        'S-1-5-4',       // Interactive
        'S-1-5-7',       // Anonymous Logon
        'S-1-5-11',      // Authenticated Users
        'S-1-5-32-545',  // Built-in Users
        'S-1-5-32-546',  // Built-in Guests
        'S-1-5-32-555',  // Remote Desktop Users
        'S-1-5-32-568',  // IIS_IUSRS
        'S-1-15-2-1',    // All Application Packages
        'S-1-15-2-2',    // All Restricted Application Packages
    ];

    /**
     * The optional reader is a test seam. Production always reads the actual
     * ACL through Windows PowerShell and never assumes that the profile is safe.
     *
     * @param  (callable(string): array<mixed>)|null  $reader
     */
    public function __construct(private readonly mixed $reader = null) {}

    public function assertRestricted(string $directory): void
    {
        if (! is_dir($directory)) {
            throw new PrivateQrDirectoryFailure('target-not-directory');
        }

        try {
            if ($this->reader !== null) {
                $rules = ($this->reader)($directory);
            } elseif (DIRECTORY_SEPARATOR !== '\\') {
                $permissions = fileperms($directory);
                if ($permissions === false || ($permissions & 0077) !== 0) {
                    throw new PrivateQrDirectoryFailure('acl-rejected');
                }

                return;
            } else {
                $rules = $this->readWindowsRules($directory);
            }
        } catch (PrivateQrDirectoryFailure $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new PrivateQrDirectoryFailure('acl-check-failed');
        }

        if (! is_array($rules) || $rules === []) {
            throw new PrivateQrDirectoryFailure('acl-result-invalid');
        }

        foreach ($rules as $rule) {
            if (! is_array($rule)
                || ! is_string($rule['sid'] ?? null)
                || ! is_string($rule['access'] ?? null)
                || ! is_numeric($rule['rights'] ?? null)
                || ! is_bool($rule['inherited'] ?? null)) {
                throw new PrivateQrDirectoryFailure('acl-result-invalid');
            }

            if (strtolower($rule['access']) !== 'allow') {
                continue;
            }

            $isBroadPrincipal = in_array($rule['sid'], self::BROAD_PRINCIPAL_SIDS, true);
            $grantsSensitiveAccess = (((int) $rule['rights']) & (self::READ_ACCESS_MASK | self::WRITE_ACCESS_MASK)) !== 0;

            // GetAccessRules includes explicit and inherited ACEs; broad
            // read/write access is rejected in exactly the same way.
            if ($isBroadPrincipal && $grantsSensitiveAccess) {
                throw new PrivateQrDirectoryFailure('acl-rejected');
            }
        }
    }

    /** @return list<array{sid: string, access: string, rights: int, inherited: bool}> */
    private function readWindowsRules(string $directory): array
    {
        $encodedPath = base64_encode($directory);
        $script = <<<'POWERSHELL'
$ErrorActionPreference = 'Stop'
$manifest = Join-Path $PSHOME 'Modules\Microsoft.PowerShell.Security\Microsoft.PowerShell.Security.psd1'
if (-not (Test-Path -LiteralPath $manifest -PathType Leaf)) { exit 31 }
Import-Module -Name $manifest -ErrorAction Stop
$path = [Text.Encoding]::UTF8.GetString([Convert]::FromBase64String('__PATH__'))
$acl = Get-Acl -LiteralPath $path -ErrorAction Stop
$entries = @($acl.GetAccessRules($true, $true, [System.Security.Principal.SecurityIdentifier]) | ForEach-Object {
    [pscustomobject]@{
        sid = $_.IdentityReference.Value
        access = [string]$_.AccessControlType
        rights = [int]$_.FileSystemRights
        inherited = [bool]$_.IsInherited
    }
})
ConvertTo-Json -InputObject $entries -Compress -Depth 3
POWERSHELL;
        $script = str_replace('__PATH__', $encodedPath, $script);
        $encodedScript = base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));
        $process = new Process([
            'powershell.exe', '-NoLogo', '-NoProfile', '-NonInteractive', '-EncodedCommand', $encodedScript,
        ]);
        $process->setTimeout(8);

        try {
            $process->run();
        } catch (Throwable) {
            throw new PrivateQrDirectoryFailure('acl-check-failed');
        }

        if (! $process->isSuccessful()) {
            throw new PrivateQrDirectoryFailure('acl-check-failed');
        }

        try {
            $rules = json_decode(trim($process->getOutput()), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new PrivateQrDirectoryFailure('acl-result-invalid');
        }

        if (isset($rules['sid'])) {
            $rules = [$rules];
        }

        return $rules;
    }
}
