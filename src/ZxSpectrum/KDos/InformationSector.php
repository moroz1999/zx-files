<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\KDos;

use ZxFiles\Binary\Binary;

/**
 * The first sector of the catalogue track: the disk's name and the geometry it was
 * formatted to, which K-DOS writes and checks itself.
 *
 * @internal
 */
final readonly class InformationSector
{
    private const int NAME_OFFSET = 3;
    private const int NAME_LENGTH = 10;
    private const int TRACKS_OFFSET = 0x1D;
    private const int LAST_SECTOR_OFFSET = 0x1E;
    private const int LAST_SIDE_OFFSET = 0x1F;
    private const int TOTAL_BLOCKS_OFFSET = 0x22;
    private const int MAXIMUM_SIDES = 2;

    public function __construct(
        public string $label,
        public int $tracks,
        public int $lastSectorId,
        public int $sides,
        public int $totalBlocks,
    ) {
    }

    public static function read(Binary $sector): self
    {
        return new self(
            label: rtrim($sector->slice(self::NAME_OFFSET, self::NAME_LENGTH), " \x00"),
            tracks: $sector->byteAt(self::TRACKS_OFFSET),
            lastSectorId: $sector->byteAt(self::LAST_SECTOR_OFFSET),
            sides: $sector->byteAt(self::LAST_SIDE_OFFSET) + 1,
            totalBlocks: $sector->reader(self::TOTAL_BLOCKS_OFFSET)->readWord(),
        );
    }

    /** A disk K-DOS could have formatted: its sectors, one or two sides, blocks to match. */
    public function isPlausible(): bool
    {
        $hasItsSectors = $this->lastSectorId === KDosGeometry::SECTORS_PER_TRACK - 1;
        $hasItsSides = $this->sides >= 1 && $this->sides <= self::MAXIMUM_SIDES;
        $blocks = intdiv($this->tracks * $this->sides * KDosGeometry::SECTORS_PER_TRACK, KDosGeometry::SECTORS_PER_BLOCK);

        return $hasItsSectors && $hasItsSides && $this->tracks > 0 && $this->totalBlocks === $blocks;
    }
}
