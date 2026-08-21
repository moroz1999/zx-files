<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\FileSystem\FileSystemParser;
use ZxFiles\Media\SectorImage;
use ZxFiles\System;

/**
 * MDOS, the file system of the Didaktik D40 and D80 drives.
 *
 * It is built like MS-DOS and unlike everything else here: a boot sector that names the
 * disk, a twelve bit FAT that chains the sectors of a file, and a catalogue of 128 records
 * of 32 bytes. All three live in the first fourteen sectors, and every sector is addressed
 * by a single number counted from the start of the disk.
 */
final readonly class MDosFileSystem implements FileSystemParser
{
    public function __construct(private CatalogueEntryReader $entryReader = new CatalogueEntryReader())
    {
    }

    #[Override]
    public function system(): System
    {
        return System::MDos;
    }

    /**
     * MDOS signs its disks: the text "SDOS" sits in the boot sector so the system knows its
     * own. That, a geometry it could have formatted, and a catalogue that reads as one, is
     * as much as a disk can say about itself.
     */
    #[Override]
    public function detect(SectorImage $image): bool
    {
        $geometry = MDosGeometry::of($image);
        $boot = $this->readBootSector($image, $geometry);
        if (!$boot->isSigned || !$boot->isPlausible()) {
            return false;
        }

        foreach ($this->readEntries($image, $geometry) as $entry) {
            $isPlausible = $entry->isPlausible() && $entry->firstSector < $geometry->totalSectors;
            if (!$isPlausible) {
                return false;
            }
        }

        return true;
    }

    #[Override]
    public function parse(SectorImage $image): MDosVolume
    {
        $geometry = MDosGeometry::of($image);
        $boot = $this->readBootSector($image, $geometry);
        $table = $this->readAllocationTable($image, $geometry);

        $files = [];
        foreach ($this->readEntries($image, $geometry) as $entry) {
            $files[] = $this->readFile($image, $geometry, $table, $entry);
        }

        return new MDosVolume(
            label: rtrim($boot->label, "\x00 "),
            files: $files,
            id: $boot->id,
            tracks: $boot->tracks,
            sides: $boot->sides,
            sectorsPerTrack: $boot->sectorsPerTrack,
            totalSectors: $geometry->totalSectors,
            freeSectors: $table->freeSectors($geometry),
            badSectors: $table->badSectors($geometry),
        );
    }

    public function readBootSector(SectorImage $image, MDosGeometry $geometry): BootSector
    {
        $sector = $geometry->sectorAt($image, MDosGeometry::BOOT_SECTOR);

        return BootSector::read(Binary::fromString($sector?->bytes() ?? ''));
    }

    /**
     * The records that describe a file. An erased one is overwritten rather than marked, so
     * a record that is not a file is not a file that was deleted.
     *
     * @return list<CatalogueEntry>
     */
    private function readEntries(SectorImage $image, MDosGeometry $geometry): array
    {
        $entries = [];
        $perSector = intdiv(MDosGeometry::SECTOR_LENGTH, CatalogueEntry::LENGTH);

        for ($index = 0; $index < MDosGeometry::DIRECTORY_SECTORS; $index++) {
            $sector = $geometry->sectorAt($image, MDosGeometry::DIRECTORY_SECTOR + $index);
            $binary = Binary::fromString($sector?->bytes() ?? '');

            for ($record = 0; $record < $perSector; $record++) {
                $entry = $this->entryReader->read($binary, $record * CatalogueEntry::LENGTH);
                if ($entry->isUsed()) {
                    $entries[] = $entry;
                }
            }
        }

        return $entries;
    }

    private function readAllocationTable(SectorImage $image, MDosGeometry $geometry): FileAllocationTable
    {
        $bytes = '';
        for ($index = 0; $index < MDosGeometry::FAT_SECTORS; $index++) {
            $sector = $geometry->sectorAt($image, MDosGeometry::FIRST_FAT_SECTOR + $index);
            $bytes .= str_pad(
                substr($sector?->bytes() ?? '', 0, MDosGeometry::SECTOR_LENGTH),
                MDosGeometry::SECTOR_LENGTH,
                "\x00",
            );
        }

        return new FileAllocationTable($bytes);
    }

    private function readFile(
        SectorImage $image,
        MDosGeometry $geometry,
        FileAllocationTable $table,
        CatalogueEntry $entry,
    ): MDosFile {
        $chain = SectorChain::read($table, $geometry, $entry->firstSector);

        return new MDosFile(
            entry: $entry,
            sectorCount: $chain->length(),
            isChainComplete: $chain->isComplete,
            isConsistent: $chain->storedLength() === $entry->length,
            firstSector: $entry->firstSector,
            data: new MDosFileData($image, $geometry, $chain->sectors, $entry->length),
        );
    }
}
