<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

/**
 * Position of a file on the disk surface, in whole sectors.
 */
final readonly class DiskPlacement
{
    public function __construct(
        public int $track,
        public int $sector,
    ) {
    }

    public static function start(): self
    {
        return new self(DiskGeometry::FIRST_DATA_TRACK, 0);
    }

    public function absoluteSector(): int
    {
        return $this->track * DiskGeometry::SECTORS_PER_TRACK + $this->sector;
    }

    public function advance(int $sectors): self
    {
        $absolute = $this->absoluteSector() + $sectors;

        return new self(
            intdiv($absolute, DiskGeometry::SECTORS_PER_TRACK),
            $absolute % DiskGeometry::SECTORS_PER_TRACK,
        );
    }
}
