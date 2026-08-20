<?php

declare(strict_types=1);

namespace ZxFiles\Disk\Info;

final readonly class BasicProgramInfo implements DiskFileInfo
{
    public function __construct(
        public int $programWithVariablesLength,
        public int $programLength,
    ) {
    }

    public function declaredLength(): int
    {
        return $this->programWithVariablesLength;
    }

    public function hasVariables(): bool
    {
        return $this->programWithVariablesLength > $this->programLength;
    }
}
