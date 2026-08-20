<?php

declare(strict_types=1);

namespace ZxFiles\Archive\Tar;

/**
 * One decoded tar header, before its data is bound to it.
 */
final readonly class TarEntry
{
    public const int BLOCK_SIZE = 512;
    public const int HEADER_LENGTH = 512;

    public function __construct(
        public string $path,
        public TarEntryType $type,
        public int $size,
        public int $mode,
        public int $userId,
        public int $groupId,
        public string $userName,
        public string $groupName,
        public int $modifiedAt,
        public int $dataOffset,
        public bool $isChecksumValid,
        public bool $hasUstarMagic,
    ) {
    }

    /** Data is padded to a whole number of blocks. */
    public function paddedSize(): int
    {
        return intdiv($this->size + self::BLOCK_SIZE - 1, self::BLOCK_SIZE) * self::BLOCK_SIZE;
    }
}
