<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

/**
 * One 32 byte descriptor from an IS-DOS catalogue.
 *
 *   0   8  name
 *   8   3  type
 *   11  1  status register
 *   12  2  default load address
 *   14  3  length in bytes
 *   17  2  first block, or the block of the segment table when the file is segmented
 *   19  1  special
 *   26  2  checksum
 *   28  2  time
 *   30  2  date
 */
final readonly class CatalogueEntry
{
    public const int LENGTH = 32;

    public function __construct(
        public string $name,
        public string $type,
        public FileStatus $status,
        public int $loadAddress,
        public int $length,
        public int $block,
        public int $checksum,
        public int $time,
        public int $date,
    ) {
    }

    public function fullName(): string
    {
        return $this->type === '' ? $this->name : $this->name . '.' . $this->type;
    }
}
