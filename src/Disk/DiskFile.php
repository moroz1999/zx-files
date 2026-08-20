<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

use ZxFiles\Binary\BinarySlice;
use ZxFiles\Disk\Info\DiskFileInfo;

final readonly class DiskFile
{
    public function __construct(
        public string $name,
        public string $extension,
        public ?DiskFileType $type,
        public DiskFileInfo $info,
        public DiskPlacement $placement,
        public int $sectorsLength,
        public int $dataLength,
        public bool $isDeleted,
        private BinarySlice $data,
    ) {
    }

    public static function fromCatalogueEntry(
        CatalogueEntry $entry,
        DiskPlacement $placement,
        BinarySlice $data,
    ): self {
        return new self(
            name: $entry->name,
            extension: $entry->extension,
            type: $entry->type,
            info: $entry->info,
            placement: $placement,
            sectorsLength: $entry->sectorsLength,
            dataLength: $entry->dataLength,
            isDeleted: $entry->isDeleted,
            data: $data,
        );
    }

    public function fullName(): string
    {
        return $this->extension === '' ? $this->name : $this->name . '.' . $this->extension;
    }

    public function contents(): string
    {
        return $this->data->bytes();
    }

    public function isTruncated(): bool
    {
        return $this->data->isTruncated();
    }
}
