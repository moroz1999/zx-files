<?php

declare(strict_types=1);

namespace ZxFiles\Disk\Info;

final readonly class CodeInfo implements DiskFileInfo
{
    public function __construct(
        public int $startAddress,
        public int $length,
    ) {
    }

    public function declaredLength(): int
    {
        return $this->length;
    }
}
