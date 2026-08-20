<?php

declare(strict_types=1);

namespace ZxFiles\Exception;

use RuntimeException;

final class UnsupportedContainerException extends RuntimeException implements ZxFilesException
{
    public static function forPath(string $path): self
    {
        return new self(sprintf('No parser recognises the container "%s".', $path));
    }
}
