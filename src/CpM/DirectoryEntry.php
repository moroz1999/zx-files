<?php

declare(strict_types=1);

namespace ZxFiles\CpM;

/**
 * One raw 32 byte CP/M directory entry.
 */
final readonly class DirectoryEntry
{
    public const int LENGTH = 32;
    public const int FREE = 0xE5;
    public const int LABEL = 0x20;
    public const int MAXIMUM_USER = 15;
    public const int RECORD_LENGTH = 128;

    /**
     * @param list<int> $blocks allocation pointers, zeroes stripped
     */
    public function __construct(
        public int $status,
        public string $name,
        public string $extension,
        public int $extent,
        public int $recordCount,
        public int $lastRecordBytes,
        public array $blocks,
        public bool $isReadOnly,
        public bool $isSystem,
        public bool $isArchived,
    ) {
    }

    public function isFile(): bool
    {
        return $this->status <= self::MAXIMUM_USER;
    }

    public function isLabel(): bool
    {
        return $this->status === self::LABEL;
    }

    public function user(): int
    {
        return $this->status;
    }

    public function fullName(): string
    {
        return $this->extension === '' ? $this->name : $this->name . '.' . $this->extension;
    }

    /** Bytes this entry accounts for, counted in 128 byte records. */
    public function byteCount(): int
    {
        return $this->recordCount * self::RECORD_LENGTH;
    }
}
