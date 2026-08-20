<?php

declare(strict_types=1);

namespace ZxFiles\Exception;

use RuntimeException;

final class UnreadableFileException extends RuntimeException implements ZxFilesException
{
    public static function forPath(string $path): self
    {
        return new self(sprintf('Unable to read file "%s".', $path));
    }
}
