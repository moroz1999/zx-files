<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use ZxFiles\Media\SectorImage;

/**
 * The shape of the disk, as the file system itself counts it: four directory tracks on
 * side 0, ten 512 byte sectors along every track, and a data area addressed by the bits of
 * the allocation maps.
 *
 * Nothing in an image declares any of this, so it is taken from the surface the media layer
 * produced rather than from the file.
 *
 * @internal
 */
final readonly class MgtGeometry
{
    public const int SECTOR_LENGTH = 512;
    public const int SECTORS_PER_TRACK = 10;
    /** Tracks 0 to 3 of side 0 hold the catalogue and are outside the data area. */
    public const int DIRECTORY_TRACKS = 4;
    public const int DIRECTORY_ENTRIES = 80;
    /** A data sector keeps this much file; the last two bytes point at the next sector. */
    public const int SECTOR_DATA_LENGTH = 510;

    public int $entriesPerSector;

    public function __construct(
        public int $cylinders,
        public int $heads,
        public int $sectorsPerTrack = self::SECTORS_PER_TRACK,
    ) {
        $this->entriesPerSector = intdiv(self::SECTOR_LENGTH, CatalogueEntry::LENGTH);
    }

    public static function of(SectorImage $image): self
    {
        $sectorIds = $image->sectorIds(0, 0);

        return new self(
            cylinders: $image->cylinders,
            heads: $image->heads,
            sectorsPerTrack: $sectorIds === [] ? self::SECTORS_PER_TRACK : count($sectorIds),
        );
    }

    /**
     * Where entry $index lives. The four directory tracks are not contiguous in an image
     * whose sides alternate, so an entry has to be located by sector, never by a flat offset
     * into the first 20 480 bytes.
     */
    public function entryAddress(int $index): SectorAddress
    {
        $sectorIndex = intdiv($index, $this->entriesPerSector);

        return new SectorAddress(
            cylinder: intdiv($sectorIndex, $this->sectorsPerTrack),
            side: 0,
            sector: $sectorIndex % $this->sectorsPerTrack + 1,
        );
    }

    /** Offset of entry $index inside the sector that holds it. */
    public function entryOffset(int $index): int
    {
        return $index % $this->entriesPerSector * CatalogueEntry::LENGTH;
    }

    /**
     * Bit of the allocation maps that stands for this sector, or null when the address is
     * not a data sector at all. Side 0 begins after the directory tracks, side 1 follows it
     * whole: on the standard 80 track disk that is 760 + 800 = 1560 bits.
     */
    public function bitIndex(SectorAddress $address): ?int
    {
        $sector = $address->sector - 1;
        $isOnDisk = $address->cylinder < $this->cylinders && $address->side < $this->heads;
        if ($sector < 0 || $sector >= $this->sectorsPerTrack || !$isOnDisk) {
            return null;
        }

        $index = $address->side === 0
            ? ($address->cylinder - self::DIRECTORY_TRACKS) * $this->sectorsPerTrack + $sector
            : $this->sideOneOffset() + $address->cylinder * $this->sectorsPerTrack + $sector;

        return $index >= 0 && $index < $this->dataSectors() ? $index : null;
    }

    public function dataSectors(): int
    {
        return $this->sideOneOffset() + ($this->heads - 1) * $this->cylinders * $this->sectorsPerTrack;
    }

    private function sideOneOffset(): int
    {
        return ($this->cylinders - self::DIRECTORY_TRACKS) * $this->sectorsPerTrack;
    }
}
