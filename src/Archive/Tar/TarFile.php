<?php

declare(strict_types=1);

namespace ZxFiles\Archive\Tar;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\File;

final readonly class TarFile implements File
{
    public string $name;
    public string $extension;
    public string $fullName;
    public bool $isDeleted;

    public function __construct(
        /** Full path inside the archive, directories included. */
        public string $path,
        public int $size,
        public int $mode,
        public int $userId,
        public int $groupId,
        public string $userName,
        public string $groupName,
        public int $modifiedAt,
        private ByteSource $data,
    ) {
        $baseName = basename($path);
        $dot = strrpos($baseName, '.');
        $this->name = $dot === false || $dot === 0 ? $baseName : substr($baseName, 0, $dot);
        $this->extension = $dot === false || $dot === 0 ? '' : substr($baseName, $dot + 1);
        $this->fullName = $baseName;
        // An archive holds what was put in it; nothing in it is marked as erased.
        $this->isDeleted = false;
    }

    public static function fromEntry(TarEntry $entry, ByteSource $data): self
    {
        return new self(
            path: $entry->path,
            size: $entry->size,
            mode: $entry->mode,
            userId: $entry->userId,
            groupId: $entry->groupId,
            userName: $entry->userName,
            groupName: $entry->groupName,
            modifiedAt: $entry->modifiedAt,
            data: $data,
        );
    }

    #[Override]
    public function contents(): string
    {
        return $this->data->bytes();
    }

    #[Override]
    public function isTruncated(): bool
    {
        return $this->data->isTruncated();
    }
}
