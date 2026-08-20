<?php

declare(strict_types=1);

namespace ZxFiles\Binary;

/**
 * Where the bytes of a file come from. Contiguous on TR-DOS and on tape, scattered across
 * allocation blocks on CP/M — either way it is resolved only when the caller asks for it.
 */
interface ByteSource
{
    public int $length { get; }

    public function bytes(): string;

    public function isTruncated(): bool;
}
