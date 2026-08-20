<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\File;

final readonly class IsDosFile implements File
{
    public string $name;
    public string $extension;
    public string $fullName;
    public int $size;
    public bool $isDeleted;

    public function __construct(
        CatalogueEntry $entry,
        public string $path,
        /** The same name and path in UTF-8; the raw ones stay as recorded on the disk. */
        public string $displayName,
        public string $displayPath,
        public int $loadAddress,
        public bool $isSegmented,
        public bool $isHidden,
        public int $date,
        public int $time,
        private ByteSource $data,
    ) {
        $this->name = $entry->name;
        $this->extension = $entry->type;
        $this->fullName = $entry->fullName();
        $this->size = $entry->length;
        $this->isDeleted = !$entry->status->exists();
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
