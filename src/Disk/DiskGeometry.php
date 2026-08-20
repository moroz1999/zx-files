<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

/**
 * Sector arithmetic shared by every TR-DOS container.
 */
final readonly class DiskGeometry
{
    public const int SECTOR_LENGTH = 256;
    public const int SECTORS_PER_TRACK = 16;
    public const int TRACK_LENGTH = self::SECTOR_LENGTH * self::SECTORS_PER_TRACK;
    /** Track 0 holds the catalogue and the disk information sector. */
    public const int FIRST_DATA_TRACK = 1;

    public function byteOffset(DiskPlacement $placement): int
    {
        return $placement->absoluteSector() * self::SECTOR_LENGTH;
    }

    public function sectorsFor(int $bytes): int
    {
        return (int)ceil($bytes / self::SECTOR_LENGTH);
    }

    public function totalSectors(DiskType $type): int
    {
        return $type->tracks() * $type->sides() * self::SECTORS_PER_TRACK;
    }
}
