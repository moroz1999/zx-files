<?php

declare(strict_types=1);

namespace ZxFiles\Exception;

use RuntimeException;

final class InvalidContainerException extends RuntimeException implements ZxFilesException
{
    public static function signatureMismatch(string $container, string $expectedSignature): self
    {
        return new self(sprintf('%s signature "%s" not found.', $container, $expectedSignature));
    }

    public static function tooShort(string $container, int $expectedLength, int $actualLength): self
    {
        return new self(
            sprintf('%s requires at least %d bytes, got %d.', $container, $expectedLength, $actualLength),
        );
    }
}
