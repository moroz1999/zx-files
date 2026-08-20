<?php

declare(strict_types=1);

namespace ZxFiles\CpM;

/**
 * The parameters a CP/M file system needs to locate anything: how large a block is, how
 * many of them the directory occupies, and where the data area starts.
 */
final readonly class DiskParameterBlock
{
    public int $sectorsPerBlock;
    public int $directoryEntries;
    /** Bytes addressed by one directory entry before it spills into the next extent. */
    public int $extentCapacity;

    public function __construct(
        public int $tracksPerSide,
        public int $sides,
        public int $sectorsPerTrack,
        public int $sectorSize,
        public int $reservedTracks,
        public int $blockSize,
        public int $directoryBlocks,
        public int $firstSectorId = 1,
        /** Sides are interleaved cylinder by cylinder rather than stored one after another. */
        public bool $alternatingSides = true,
    ) {
        $this->sectorsPerBlock = intdiv($blockSize, $sectorSize);
        $this->directoryEntries = intdiv($directoryBlocks * $blockSize, DirectoryEntry::LENGTH);
        $this->extentCapacity = 16 * $blockSize;
    }

    public function totalBlocks(): int
    {
        $dataTracks = $this->tracksPerSide * $this->sides - $this->reservedTracks;

        return intdiv($dataTracks * $this->sectorsPerTrack * $this->sectorSize, $this->blockSize);
    }

    /** Above 255 blocks CP/M switches to sixteen bit allocation pointers. */
    public function usesWordBlockPointers(): bool
    {
        return $this->totalBlocks() > 255;
    }

    public function blockPointersPerEntry(): int
    {
        return $this->usesWordBlockPointers() ? 8 : 16;
    }

    /**
     * How many 16 KB logical extents one directory entry covers.
     */
    public function extentMask(): int
    {
        $pointerBytes = $this->usesWordBlockPointers() ? 2 : 1;
        $capacity = intdiv(16, $pointerBytes) * $this->blockSize;

        return intdiv($capacity, 16384) - 1;
    }
}
