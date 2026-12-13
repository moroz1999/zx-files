<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\KDos;

use ZxFiles\Binary\ByteSource;
use ZxFiles\Media\SectorImage;

/**
 * Where K-DOS keeps things. Ten sectors of 512 bytes a track, numbered from 0; a logical
 * sector covers both sides of a track before the next track, and a block is two sectors.
 *
 * @internal
 */
final readonly class KDosGeometry
{
    public const int SECTOR_LENGTH = 512;
    public const int SECTORS_PER_TRACK = 10;
    public const int SECTORS_PER_BLOCK = 2;
    public const int BLOCK_LENGTH = self::SECTOR_LENGTH * self::SECTORS_PER_BLOCK;
    /** The catalogue sits on track 20, side 0, whatever the disk's size. */
    public const int CATALOGUE_TRACK = 20;
    public const int INFORMATION_SECTOR = 0;
    public const int FIRST_ENTRY_SECTOR = 1;
    public const int LAST_ENTRY_SECTOR = 9;

    public function __construct(
        public int $sides,
        public int $totalBlocks,
    ) {
    }

    /** The sector of logical number `$number`, or null when the disk has none there. */
    public function logicalSector(SectorImage $image, int $number): ?ByteSource
    {
        $perTrack = self::SECTORS_PER_TRACK * $this->sides;

        return $image->sector(
            intdiv($number, $perTrack),
            intdiv($number, self::SECTORS_PER_TRACK) % $this->sides,
            $number % self::SECTORS_PER_TRACK,
        );
    }

    public static function catalogueSector(SectorImage $image, int $sectorId): ?ByteSource
    {
        return $image->sector(self::CATALOGUE_TRACK, 0, $sectorId);
    }
}
