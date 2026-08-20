<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use ZxFiles\Binary\Binary;

/**
 * The first descriptor of every catalogue, which describes the catalogue itself. It is 23
 * bytes and laid out differently from the 32 byte file descriptors that follow it.
 *
 *   0   8  name
 *   8   3  type, spaces
 *   11  1  status register
 *   12  2  first block of the parent catalogue
 *   14  2  size of the catalogue in bytes
 *   16  1  nesting level
 *   17  2  block of the segment table
 *   19  2  first block of the catalogue
 *   21  1  number of entries
 *   22  1  number of entries that are not directories
 */
final readonly class DirectoryDescriptor
{
    public function __construct(
        public string $name,
        public FileStatus $status,
        public int $parentBlock,
        public int $size,
        public int $level,
        public int $segmentTableBlock,
        public int $firstBlock,
        public int $entries,
        public int $fileEntries,
    ) {
    }

    public static function read(Binary $catalogue): ?self
    {
        $reader = $catalogue->reader();
        $name = rtrim($reader->readString(8), " \x00");
        $reader->skip(3);
        $status = new FileStatus($reader->readByte());
        if (!$status->isDirectory()) {
            return null;
        }

        return new self(
            name: $name,
            status: $status,
            parentBlock: $reader->readWord(),
            size: $reader->readWord(),
            level: $reader->readByte(),
            segmentTableBlock: $reader->readWord(),
            firstBlock: $reader->readWord(),
            entries: $reader->readByte(),
            fileEntries: $reader->readByte(),
        );
    }
}
