<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

/**
 * The sectors of one file, in the order the FAT chains them.
 *
 * A damaged table must not trap the parser, so a sector is never visited twice and the walk
 * stops at the first entry that is not a data sector of this disk.
 *
 * @internal
 */
final readonly class SectorChain
{
    /**
     * @param list<int> $sectors
     * @param bool $isComplete whether the chain ended on an entry that ends a file
     * @param int $lastSectorBytes bytes of the last sector that belong to the file
     */
    public function __construct(
        public array $sectors,
        public bool $isComplete,
        public int $lastSectorBytes,
    ) {
    }

    public static function read(FileAllocationTable $table, MDosGeometry $geometry, int $first): self
    {
        $sectors = [];
        $visited = [];
        $current = $first;

        while (count($sectors) < $geometry->dataSectors()) {
            $isUsable = $geometry->isDataSector($current) && !isset($visited[$current]);
            if (!$isUsable) {
                break;
            }

            $entry = $table->entry($current);
            if ($entry === FileAllocationTable::EMPTY_FILE) {
                // The record of a file with no bytes points at a sector marked as empty.
                return new self($sectors, $sectors === [], 0);
            }

            $visited[$current] = true;
            $sectors[] = $current;

            if ($table->isEndOfFile($entry)) {
                return new self($sectors, true, $table->bytesInLastSector($entry));
            }

            $current = $entry;
        }

        return new self($sectors, false, 0);
    }

    public function length(): int
    {
        return count($this->sectors);
    }

    /**
     * What the chain itself says the file holds: whole sectors, and the tail of the last
     * one. The tail is the length modulo 512, so a zero there means the last sector is full.
     */
    public function storedLength(): int
    {
        if ($this->sectors === []) {
            return 0;
        }

        if (!$this->isComplete) {
            return count($this->sectors) * MDosGeometry::SECTOR_LENGTH;
        }

        $tail = $this->lastSectorBytes === 0 ? MDosGeometry::SECTOR_LENGTH : $this->lastSectorBytes;

        return (count($this->sectors) - 1) * MDosGeometry::SECTOR_LENGTH + $tail;
    }
}
