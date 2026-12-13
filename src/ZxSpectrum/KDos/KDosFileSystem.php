<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\KDos;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\Binary\ByteSequence;
use ZxFiles\Binary\ByteSource;
use ZxFiles\FileSystem\FileSystemParser;
use ZxFiles\Media\SectorImage;
use ZxFiles\System;

/**
 * K-DOS, the file system of the Kempston Disc interface.
 *
 * Everything lives on track 20, side 0: its first sector names the disk and states the
 * geometry, the nine after it hold 144 records of 32 bytes. A file occupies contiguous
 * blocks of 1 KB from the one its record names, so no allocation chain has to be walked.
 */
final readonly class KDosFileSystem implements FileSystemParser
{
    private const int ENTRIES_PER_SECTOR = KDosGeometry::SECTOR_LENGTH / CatalogueEntry::LENGTH;

    #[Override]
    public function system(): System
    {
        return System::KDos;
    }

    /**
     * Nothing signs a K-DOS disk, but its information sector states a geometry K-DOS could
     * have formatted, and the media has to agree: ten sectors numbered from 0.
     */
    #[Override]
    public function detect(SectorImage $image): bool
    {
        $information = $this->readInformation($image);
        if ($information === null || !$information->isPlausible()) {
            return false;
        }

        $sectorIds = $image->sectorIds(0, 0);
        sort($sectorIds);

        return $sectorIds === range(0, KDosGeometry::SECTORS_PER_TRACK - 1);
    }

    #[Override]
    public function parse(SectorImage $image): KDosVolume
    {
        $information = $this->readInformation($image);
        $geometry = new KDosGeometry(
            sides: max(1, $information?->sides ?? 1),
            totalBlocks: $information?->totalBlocks ?? 0,
        );

        $files = [];
        foreach ($this->readEntries($image) as $entry) {
            $isFile = $entry->isFile();
            if (!$isFile || $entry->type === null) {
                continue;
            }
            $files[] = new KDosFile(
                entry: $entry,
                type: $entry->type,
                firstBlock: $entry->firstBlock,
                data: $this->readData($image, $geometry, $entry),
            );
        }

        return new KDosVolume(
            label: $information?->label ?? '',
            files: $files,
            totalBlocks: $geometry->totalBlocks,
        );
    }

    private function readInformation(SectorImage $image): ?InformationSector
    {
        $sector = KDosGeometry::catalogueSector($image, KDosGeometry::INFORMATION_SECTOR);
        if ($sector === null || $sector->length !== KDosGeometry::SECTOR_LENGTH) {
            return null;
        }

        return InformationSector::read(Binary::fromString($sector->bytes()));
    }

    /**
     * @return list<CatalogueEntry>
     */
    private function readEntries(SectorImage $image): array
    {
        $entries = [];
        for ($sectorId = KDosGeometry::FIRST_ENTRY_SECTOR; $sectorId <= KDosGeometry::LAST_ENTRY_SECTOR; $sectorId++) {
            $sector = KDosGeometry::catalogueSector($image, $sectorId);
            if ($sector === null) {
                continue;
            }
            $bytes = Binary::fromString($sector->bytes());
            for ($index = 0; $index < self::ENTRIES_PER_SECTOR; $index++) {
                $offset = $index * CatalogueEntry::LENGTH;
                $entries[] = CatalogueEntry::read(Binary::fromString($bytes->slice($offset, CatalogueEntry::LENGTH)));
            }
        }

        return $entries;
    }

    /**
     * The sectors the file's blocks cover, up to the first one the disk does not have: a
     * record pointing off the disk leaves its file truncated, not the disk unreadable.
     */
    private function readData(SectorImage $image, KDosGeometry $geometry, CatalogueEntry $entry): ByteSource
    {
        $sectorCount = intdiv($entry->length + KDosGeometry::SECTOR_LENGTH - 1, KDosGeometry::SECTOR_LENGTH);
        $firstSector = $entry->firstBlock * KDosGeometry::SECTORS_PER_BLOCK;
        $lastSector = $geometry->totalBlocks * KDosGeometry::SECTORS_PER_BLOCK;

        $parts = [];
        for ($number = $firstSector; $number < $firstSector + $sectorCount && $number < $lastSector; $number++) {
            $sector = $geometry->logicalSector($image, $number);
            if ($sector === null) {
                break;
            }
            $parts[] = $sector;
        }

        return new ByteSequence($parts, $entry->length);
    }
}
