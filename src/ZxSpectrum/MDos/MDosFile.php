<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\File;

/**
 * A file in an MDOS catalogue.
 *
 * MDOS stores no header in front of a file: the record holds everything the ZX Spectrum
 * header would, so `contents()` is the file itself, and what it means is in `type`,
 * `startAddress()` and `autoStartLine()`.
 */
final readonly class MDosFile implements File
{
    /** A BASIC line is numbered from 1 to 9999; a program that starts at none records zero. */
    private const int FIRST_LINE = 1;
    private const int LAST_LINE = 9999;

    public string $name;
    public string $extension;
    public string $fullName;
    public int $size;
    public bool $isDeleted;
    public ?MDosFileType $type;
    public MDosAttributes $attributes;
    public int $firstParameter;
    public int $secondParameter;

    public function __construct(
        CatalogueEntry $entry,
        /** Sectors the chain reaches, and whether it ended on a mark that ends a file. */
        public int $sectorCount,
        public bool $isChainComplete,
        /** Whether the chain holds as many bytes as the record declares. */
        public bool $isConsistent,
        public int $firstSector,
        private ByteSource $data,
    ) {
        // Names are padded with zeroes; a folder of ZXTree begins with one as well.
        $this->name = ltrim(rtrim($entry->name, "\x00 "), "\x00");
        $this->extension = $entry->extension;
        $this->fullName = $this->extension === '' ? $this->name : $this->name . '.' . $this->extension;
        $this->size = $data->length;
        // Erasing overwrites the record, so nothing is left to list as deleted.
        $this->isDeleted = false;
        $this->type = $entry->type;
        $this->attributes = $entry->attributes;
        $this->firstParameter = $entry->firstParameter;
        $this->secondParameter = $entry->secondParameter;
    }

    #[Override]
    public function contents(): string
    {
        return $this->data->bytes();
    }

    /** Where the file loads. A BASIC program has a line instead, and answers null. */
    public function startAddress(): ?int
    {
        return $this->type === MDosFileType::BasicProgram ? null : $this->firstParameter;
    }

    /** The line a BASIC program starts itself at, when it starts itself at all. */
    public function autoStartLine(): ?int
    {
        $isProgram = $this->type === MDosFileType::BasicProgram;
        $hasLine = $this->firstParameter >= self::FIRST_LINE && $this->firstParameter <= self::LAST_LINE;

        return $isProgram && $hasLine ? $this->firstParameter : null;
    }

    /** Length of a BASIC program without its variables; the other types record nothing here. */
    public function programLength(): ?int
    {
        return $this->type === MDosFileType::BasicProgram ? $this->secondParameter : null;
    }

    #[Override]
    public function isTruncated(): bool
    {
        return $this->data->isTruncated();
    }
}
