<?php

declare(strict_types=1);

namespace ZxFiles\Media;

/**
 * Sector arithmetic of a disk format. Internal to the parsers: nothing outside the library
 * addresses a container by track and sector.
 */
final readonly class SectorGeometry
{
    public function __construct(
        public int $sectorLength,
        public int $sectorsPerTrack,
        public int $sides = 2,
        public int $tracks = 80,
        /** Tracks reserved for the catalogue before user data begins. */
        public int $systemTracks = 1,
    ) {
    }

    /** TR-DOS and its Beta Disk media: 256 byte sectors, 16 per track. */
    public static function betaDisk(int $sides = 2, int $tracks = 80): self
    {
        return new self(sectorLength: 256, sectorsPerTrack: 16, sides: $sides, tracks: $tracks);
    }

    public function byteOffset(SectorAddress $address): int
    {
        return $address->absoluteSector($this->sectorsPerTrack) * $this->sectorLength;
    }

    public function sectorsFor(int $bytes): int
    {
        return (int)ceil($bytes / $this->sectorLength);
    }

    public function totalSectors(): int
    {
        return $this->tracks * $this->sides * $this->sectorsPerTrack;
    }

    public function firstDataAddress(): SectorAddress
    {
        return new SectorAddress($this->systemTracks, 0);
    }
}
