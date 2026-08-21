<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\File;

/**
 * A file in the catalogue of a DISCiPLE, +D or SAM Coupé disk.
 *
 * `contents()` returns the file as stored, header and all; `payload()` drops the header the
 * type declares. What that header is belongs to the system that wrote the disk, and is in
 * `info` — null when nothing recognised the type, and then the file is its whole allocation.
 */
final readonly class MgtFile implements File
{
    public string $name;
    public string $extension;
    public string $fullName;
    public int $size;
    public bool $isDeleted;
    public int $rawType;
    public bool $isProtected;
    public bool $isHidden;

    public function __construct(
        CatalogueEntry $entry,
        public ?MgtFileInfo $info,
        /** Sectors the record says the file holds. */
        public int $sectorCount,
        /** Sectors its chain actually reaches, and whether the chain ended properly. */
        public int $chainedSectors,
        public bool $isChainComplete,
        /** Whether the chain and the allocation map agree on what the file holds. */
        public bool $isConsistent,
        private ByteSource $data,
    ) {
        // The catalogue keeps no extension: the name is exactly the ten bytes of the record.
        $this->name = rtrim($entry->name, " \x00");
        $this->extension = '';
        $this->fullName = $this->name;
        $this->size = $data->length;
        $this->isDeleted = $entry->isErased();
        $this->rawType = $entry->rawType;
        $this->isProtected = $entry->isProtected;
        $this->isHidden = $entry->isHidden;
    }

    #[Override]
    public function contents(): string
    {
        return $this->data->bytes();
    }

    /** The file without the header its type puts in front of it. */
    public function payload(): string
    {
        return substr($this->contents(), $this->info?->headerLength ?? 0);
    }

    #[Override]
    public function isTruncated(): bool
    {
        return $this->data->isTruncated();
    }
}
