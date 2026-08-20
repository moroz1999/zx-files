<?php

declare(strict_types=1);

namespace ZxFiles;

/**
 * A file as the owning system sees it. System-specific details — load addresses, sector
 * counts, tape headers — live on the concrete implementations, not here.
 */
interface File
{
    public string $name { get; }
    public string $extension { get; }
    public string $fullName { get; }
    /** Length of the payload in bytes. */
    public int $size { get; }
    public bool $isDeleted { get; }

    public function contents(): string;

    /** True when the container ends before the file does. */
    public function isTruncated(): bool;
}
