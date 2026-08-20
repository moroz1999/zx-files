<?php

declare(strict_types=1);

namespace ZxFiles\CpM;

use ZxFiles\Binary\ByteSource;

/**
 * A CP/M file reassembled from every directory entry that carries part of it.
 */
final readonly class CpMFile
{
    public function __construct(
        public int $user,
        public string $name,
        public string $extension,
        public int $size,
        public bool $isReadOnly,
        public bool $isSystem,
        public bool $isArchived,
        public ByteSource $data,
    ) {
    }

    public function fullName(): string
    {
        return $this->extension === '' ? $this->name : $this->name . '.' . $this->extension;
    }
}
