<?php

namespace App\Support\Security;

use RuntimeException;

class PrivateQrDirectoryFailure extends RuntimeException
{
    public function __construct(public readonly string $category)
    {
        parent::__construct('Direktori privat QR tidak dapat dipersiapkan dengan aman.');
    }
}
