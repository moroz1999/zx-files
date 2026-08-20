<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Plus3Dos;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\CpM\CpMFile;
use ZxFiles\File;

/**
 * A file in a +3DOS catalogue. `contents()` returns the bytes exactly as stored, header and
 * all; `payload()` drops the +3DOS header for the files that carry one.
 */
final readonly class Plus3DosFile implements File
{
    public string $name;
    public string $extension;
    public string $fullName;
    public int $size;
    public bool $isDeleted;
    public bool $isReadOnly;
    public bool $isSystem;
    public bool $isArchived;

    public function __construct(
        CpMFile $entry,
        public ?Plus3DosHeader $header,
        public int $user,
        private ByteSource $data,
    ) {
        $this->name = $entry->name;
        $this->extension = $entry->extension;
        $this->fullName = $entry->fullName();
        $this->size = $data->length;
        $this->isReadOnly = $entry->isReadOnly;
        $this->isSystem = $entry->isSystem;
        $this->isArchived = $entry->isArchived;
        // CP/M frees a directory entry when a file is erased, so nothing deleted is listed.
        $this->isDeleted = false;
    }

    #[Override]
    public function contents(): string
    {
        return $this->data->bytes();
    }

    /**
     * File data without the +3DOS header, which is what a loader would see in memory.
     */
    public function payload(): string
    {
        if ($this->header === null) {
            return $this->contents();
        }

        return substr($this->contents(), Plus3DosHeader::LENGTH, $this->header->dataLength);
    }

    #[Override]
    public function isTruncated(): bool
    {
        return $this->data->isTruncated();
    }
}
