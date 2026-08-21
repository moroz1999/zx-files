<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use ZxFiles\Binary\ByteSource;
use ZxFiles\Media\SectorImage;

/**
 * Where MDOS keeps things, and how it counts sectors.
 *
 * MDOS has no fixed number of sectors per track, so it does not address a sector by track
 * and sector at all: a sector is a single number counted from the start of the disk. The
 * first fourteen belong to the system — the boot sector, five sectors of FAT and eight of
 * catalogue — and everything after them is file data.
 *
 * @internal
 */
final readonly class MDosGeometry
{
    public const int SECTOR_LENGTH = 512;
    public const int BOOT_SECTOR = 0;
    public const int FIRST_FAT_SECTOR = 1;
    public const int FAT_SECTORS = 5;
    /** A sector holds 341 entries of twelve bits, and half a byte is left over. */
    public const int FAT_ENTRIES_PER_SECTOR = 341;
    public const int DIRECTORY_SECTOR = 6;
    public const int DIRECTORY_SECTORS = 8;
    public const int SYSTEM_SECTORS = 14;
    public const int DIRECTORY_ENTRIES = 128;
    /** The FAT holds 1705 entries, which is as many sectors as a disk can have. */
    public const int MAX_SECTORS = self::FAT_SECTORS * self::FAT_ENTRIES_PER_SECTOR;

    public int $totalSectors;

    public function __construct(
        public int $cylinders,
        public int $heads,
        public int $sectorsPerTrack,
    ) {
        $this->totalSectors = $cylinders * $heads * $sectorsPerTrack;
    }

    public static function of(SectorImage $image): self
    {
        return new self(
            cylinders: $image->cylinders,
            heads: $image->heads,
            sectorsPerTrack: count($image->sectorIds(0, 0)),
        );
    }

    /** Sectors a file may live in: everything the system area does not hold. */
    public function isDataSector(int $sector): bool
    {
        return $sector >= self::SYSTEM_SECTORS && $sector < $this->totalSectors;
    }

    public function dataSectors(): int
    {
        return max(0, $this->totalSectors - self::SYSTEM_SECTORS);
    }

    /**
     * The bytes of one logical sector. Sides alternate cylinder by cylinder, which is the
     * order a dump of the disk is in.
     */
    public function sectorAt(SectorImage $image, int $sector): ?ByteSource
    {
        if ($sector < 0 || $sector >= $this->totalSectors || $this->sectorsPerTrack <= 0) {
            return null;
        }

        $track = intdiv($sector, $this->sectorsPerTrack);

        return $image->sector(
            intdiv($track, $this->heads),
            $track % $this->heads,
            $sector % $this->sectorsPerTrack + 1,
        );
    }
}
