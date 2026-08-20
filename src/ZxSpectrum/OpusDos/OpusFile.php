<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\OpusDos;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\File;

/**
 * A file in an Opus DOS catalogue.
 *
 * `contents()` returns the file as stored. When it was written with SAVE it begins with a
 * seven byte ZX Spectrum header, and `payload()` drops it; a file written as a stream has
 * none, and then the two are the same.
 */
final readonly class OpusFile implements File
{
    public string $name;
    public string $extension;
    public string $fullName;
    public int $size;
    public bool $isDeleted;

    public function __construct(
        CatalogueEntry $entry,
        public ?SpectrumFileHeader $header,
        public int $firstBlock,
        public int $blocks,
        private ByteSource $data,
    ) {
        // Opus DOS keeps no extension of its own: all ten bytes are the name.
        $this->name = rtrim($entry->name);
        $this->extension = '';
        $this->fullName = $this->name;
        $this->size = $data->length;
        // Deleting a file removes its record and closes the gap, so nothing is left marked.
        $this->isDeleted = false;
    }

    #[Override]
    public function contents(): string
    {
        return $this->data->bytes();
    }

    public function payload(): string
    {
        if ($this->header === null) {
            return $this->contents();
        }

        return substr($this->contents(), SpectrumFileHeader::LENGTH, $this->header->dataLength);
    }

    #[Override]
    public function isTruncated(): bool
    {
        return $this->data->isTruncated();
    }
}
