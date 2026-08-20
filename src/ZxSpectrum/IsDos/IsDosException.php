<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use RuntimeException;
use ZxFiles\Exception\ZxFilesException;

final class IsDosException extends RuntimeException implements ZxFilesException
{
    public static function notAnIsDosDevice(): self
    {
        return new self('The device has no IS-DOS boot block.');
    }
}
