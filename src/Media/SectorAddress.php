<?php

declare(strict_types=1);

namespace ZxFiles\Media;

/**
 * Position on the disk surface, in whole sectors. Internal to the parsers.
 */
final readonly class SectorAddress
{
    public function __construct(
        public int $track,
        public int $sector,
    ) {
    }

    public function absoluteSector(int $sectorsPerTrack): int
    {
        return $this->track * $sectorsPerTrack + $this->sector;
    }

    public function advance(int $sectors, int $sectorsPerTrack): self
    {
        $absolute = $this->absoluteSector($sectorsPerTrack) + $sectors;

        return new self(intdiv($absolute, $sectorsPerTrack), $absolute % $sectorsPerTrack);
    }
}
