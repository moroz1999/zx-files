<?php

declare(strict_types=1);

namespace ZxFiles\Disk\Info;

final readonly class DataArrayInfo implements DiskFileInfo
{
    public function __construct(public int $length)
    {
    }

    public function declaredLength(): int
    {
        return $this->length;
    }
}
