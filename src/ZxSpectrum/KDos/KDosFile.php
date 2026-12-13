<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\KDos;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\File;
use ZxFiles\ZxSpectrum\SpectrumFileType;

/**
 * A file in a K-DOS catalogue.
 *
 * K-DOS stores no header in front of a file: the record holds the tape header's fields,
 * so `contents()` is the file itself and what it means is in `type` and `parameter` —
 * the line a BASIC program starts at, or the address code loads to.
 */
final readonly class KDosFile implements File
{
    public string $name;
    public string $extension;
    public string $fullName;
    public int $size;
    public bool $isDeleted;
    public SpectrumFileType $type;
    public int $parameter;
    public int $secondParameter;

    public function __construct(
        CatalogueEntry $entry,
        SpectrumFileType $type,
        public int $firstBlock,
        private ByteSource $data,
    ) {
        // K-DOS records no extension: the name is all ten bytes, padded with spaces.
        $this->name = rtrim($entry->rawName, ' ');
        $this->extension = '';
        $this->fullName = $this->name;
        $this->size = $entry->length;
        // Erasing frees the record, so nothing is left to list as deleted.
        $this->isDeleted = false;
        $this->type = $type;
        $this->parameter = $entry->parameter;
        $this->secondParameter = $entry->secondParameter;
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
