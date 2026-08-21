<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

/**
 * The MDOS file allocation table: one twelve bit entry per sector of the disk, five sectors
 * of them. The entry of a sector holds the number of the next sector of the same file, so a
 * file need not be contiguous.
 *
 * Two entries share three bytes, and the halves are not laid out as they are in MS-DOS:
 *
 *   even entry: low byte in byte 0, high half in the upper half of byte 1
 *   odd  entry: high half in the lower half of byte 1, low byte in byte 2
 *
 * The packing restarts in every sector: 341 entries fill 511 and a half bytes, and the half
 * byte left over holds 13. So an entry is found from its own sector, never by counting from
 * the start of the table.
 *
 * @internal
 */
final readonly class FileAllocationTable
{
    public const int FREE = 0x000;
    /** The system area, an unformatted sector — anything a file cannot have. */
    public const int RESERVED = 0xDDD;
    public const int BAD = 0xDFF;
    /** The entry a record points at when the file it describes has no bytes at all. */
    public const int EMPTY_FILE = 0xC00;
    /** Anything from here up ends a file, and what is above it is the bytes in the last sector. */
    public const int END_OF_FILE = 0xE00;

    private const int BYTES_PER_PAIR = 3;

    private string $bytes;

    public function __construct(string $bytes)
    {
        $this->bytes = $bytes;
    }

    public function entry(int $sector): int
    {
        if ($sector < 0 || $sector >= MDosGeometry::MAX_SECTORS) {
            return self::RESERVED;
        }

        $table = intdiv($sector, MDosGeometry::FAT_ENTRIES_PER_SECTOR);
        $within = $sector % MDosGeometry::FAT_ENTRIES_PER_SECTOR;
        $offset = $table * MDosGeometry::SECTOR_LENGTH + intdiv($within, 2) * self::BYTES_PER_PAIR;

        $first = $this->byteAt($offset);
        $middle = $this->byteAt($offset + 1);
        $last = $this->byteAt($offset + 2);

        return $within % 2 === 0
            ? $first | ($middle >> 4) << 8
            : $last | ($middle & 0x0F) << 8;
    }

    public function isEndOfFile(int $entry): bool
    {
        return $entry >= self::END_OF_FILE;
    }

    /** How much of the last sector of a file is the file, taken from the entry that ends it. */
    public function bytesInLastSector(int $entry): int
    {
        return $entry - self::END_OF_FILE;
    }

    public function freeSectors(MDosGeometry $geometry): int
    {
        return $this->count($geometry, self::FREE);
    }

    public function badSectors(MDosGeometry $geometry): int
    {
        return $this->count($geometry, self::BAD);
    }

    private function count(MDosGeometry $geometry, int $value): int
    {
        $found = 0;
        for ($sector = 0; $sector < $geometry->totalSectors; $sector++) {
            if ($this->entry($sector) === $value) {
                $found++;
            }
        }

        return $found;
    }

    private function byteAt(int $offset): int
    {
        return $offset < strlen($this->bytes) ? ord($this->bytes[$offset]) : 0;
    }
}
