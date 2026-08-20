<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\File;
use ZxFiles\ZxSpectrum\TrDos\Info\TrDosFileInfo;

final readonly class TrDosFile implements File
{
    public string $fullName;

    public function __construct(
        public string $name,
        public string $extension,
        public ?TrDosFileType $type,
        public TrDosFileInfo $info,
        public int $sectorsLength,
        public int $size,
        public bool $isDeleted,
        private ByteSource $data,
    ) {
        $this->fullName = $extension === '' ? $name : $name . '.' . $extension;
    }

    public static function fromCatalogueEntry(CatalogueEntry $entry, ByteSource $data): self
    {
        return new self(
            name: $entry->name,
            extension: $entry->extension,
            type: $entry->type,
            info: $entry->info,
            sectorsLength: $entry->sectorsLength,
            size: $entry->dataLength,
            isDeleted: $entry->isDeleted,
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
