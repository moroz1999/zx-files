<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

/**
 * The catalogue: 80 records of 256 bytes on tracks 0 to 3 of side 0. It is a fixed size, so
 * a disk holds 80 files and no more.
 *
 * The same allocation is recorded twice — the sector count beside a map of the sectors
 * themselves — and that is what identifies the disk: there is no signature anywhere.
 */
final readonly class MgtCatalogue
{
    /** Control bytes never appear in a name; the padding is spaces, or zeroes on some disks. */
    private const int FIRST_PRINTABLE = 0x20;

    /**
     * @param list<CatalogueEntry> $entries every slot, in catalogue order
     */
    public function __construct(
        public MgtGeometry $geometry,
        public array $entries,
    ) {
    }

    /**
     * Records that describe a file, erased ones included: erasing sets the type to zero and
     * leaves the rest of the record where it was.
     *
     * @return list<CatalogueEntry>
     */
    public function usedEntries(): array
    {
        return array_values(array_filter(
            $this->entries,
            static fn(CatalogueEntry $entry): bool => !$entry->isUnused(),
        ));
    }

    /**
     * The files the disk still holds. Only these own their sectors: an erased record keeps a
     * map of space that the next SAVE is free to take.
     *
     * @return list<CatalogueEntry>
     */
    public function activeEntries(): array
    {
        return array_values(array_filter(
            $this->usedEntries(),
            static fn(CatalogueEntry $entry): bool => !$entry->isErased(),
        ));
    }

    /**
     * Whether this looks like a catalogue of the family at all. An empty disk cannot say so — every
     * record is zero and nothing distinguishes it from a blank image — so at least one file
     * has to be there.
     */
    public function isPlausible(): bool
    {
        $entries = $this->usedEntries();
        if ($entries === []) {
            return false;
        }

        foreach ($entries as $entry) {
            $isPlausible = $this->isEntryPlausible($entry);
            if (!$isPlausible) {
                return false;
            }
        }

        return $this->hasDistinctAllocations();
    }

    /** The sectors the files claim; free space is every data sector left out of them. */
    public function usedSectors(): int
    {
        return $this->allocatedSectors()->count();
    }

    /**
     * No sector belongs to two files at once. A catalogue read at the wrong geometry fails
     * this at once, since what it takes for records is file data.
     */
    private function hasDistinctAllocations(): bool
    {
        $claimed = 0;
        foreach ($this->activeEntries() as $entry) {
            $claimed += $entry->bitmap->count();
        }

        return $claimed === $this->allocatedSectors()->count();
    }

    private function allocatedSectors(): AllocationBitmap
    {
        $allocated = AllocationBitmap::empty();
        foreach ($this->activeEntries() as $entry) {
            $allocated = $allocated->union($entry->bitmap);
        }

        return $allocated;
    }

    private function isEntryPlausible(CatalogueEntry $entry): bool
    {
        $isSizeSane = $entry->sectorCount >= 1 && $entry->sectorCount <= $this->geometry->dataSectors();
        $isStartOnDisk = $this->geometry->bitIndex($entry->firstSector) !== null;
        if (!$isSizeSane || !$isStartOnDisk) {
            return false;
        }

        return $this->isNamePlausible($entry->name);
    }

    private function isNamePlausible(string $name): bool
    {
        if (strlen($name) !== CatalogueEntry::NAME_LENGTH) {
            return false;
        }

        foreach (str_split($name) as $character) {
            $code = ord($character);
            if ($code !== 0 && $code < self::FIRST_PRINTABLE) {
                return false;
            }
        }

        return true;
    }
}
