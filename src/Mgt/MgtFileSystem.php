<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use Override;
use ZxFiles\FileSystem\FileSystemParser;
use ZxFiles\Media\SectorImage;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * The file system of the MGT family: GDOS and G+DOS on a DISCiPLE or +D, SAMDOS and
 * MasterDOS on a SAM Coupé. The catalogue is 80 records on tracks 0 to 3 of side 0, and a
 * file is a chain of sectors whose order comes from a pointer at the end of each of them.
 *
 * Which of those systems wrote the disk is not recorded anywhere either — only the file
 * types tell — so the dialect that reads the types is injected, and one instance answers
 * for one system. Nothing here knows how the image stored the surface: an MGT and an IMG
 * differ only in the order of their tracks, and that belongs to the media layer.
 */
final readonly class MgtFileSystem implements FileSystemParser
{
    public function __construct(
        private MgtDialect $dialect,
        private CatalogueReader $catalogueReader = new CatalogueReader(),
    ) {
    }

    #[Override]
    public function system(): System
    {
        return $this->dialect->system();
    }

    public function platform(): Platform
    {
        return $this->dialect->platform();
    }

    /**
     * A plausible catalogue holding at least one file this system wrote. The catalogue alone
     * would answer for the whole family, and the types are the only thing that tells them
     * apart.
     */
    #[Override]
    public function detect(SectorImage $image): bool
    {
        $catalogue = $this->catalogueReader->read($image);
        if (!$catalogue->isPlausible()) {
            return false;
        }

        foreach ($catalogue->activeEntries() as $entry) {
            $isClaimed = $this->dialect->claims($entry);
            if ($isClaimed) {
                return true;
            }
        }

        return false;
    }

    #[Override]
    public function parse(SectorImage $image): MgtVolume
    {
        $catalogue = $this->catalogueReader->read($image);
        $geometry = $catalogue->geometry;

        $files = [];
        foreach ($catalogue->usedEntries() as $entry) {
            $files[] = $this->readFile($image, $geometry, $entry);
        }

        return new MgtVolume(
            // Neither GDOS nor SAMDOS records a disk name anywhere in the catalogue.
            label: '',
            files: $files,
            totalSectors: $geometry->dataSectors(),
            usedSectors: $catalogue->usedSectors(),
            cylinders: $geometry->cylinders,
            sides: $geometry->heads,
        );
    }

    private function readFile(SectorImage $image, MgtGeometry $geometry, CatalogueEntry $entry): MgtFile
    {
        $chain = SectorChain::read($image, $geometry, $entry->firstSector);
        $info = $this->dialect->info($entry);

        return new MgtFile(
            entry: $entry,
            info: $info,
            sectorCount: $entry->sectorCount,
            chainedSectors: $chain->length(),
            isChainComplete: $chain->isComplete,
            isConsistent: $chain->agreesWith($entry, $geometry),
            data: new MgtFileData($image, $chain->addresses, $this->storedLength($entry, $chain, $info)),
        );
    }

    /**
     * A declared length is trusted only when it fills exactly the sectors the file has, so a
     * damaged header cannot truncate real data; a type that declares nothing is reported as
     * its whole allocation.
     *
     * The sectors are counted off the chain, not off the record: the chain and the map are
     * written by the DOS as it saves, while the sector count of the record is one field that
     * a tool writing a disk image can get wrong.
     */
    private function storedLength(CatalogueEntry $entry, SectorChain $chain, ?MgtFileInfo $info): int
    {
        $isChainUsable = $chain->isComplete && $chain->length() > 0;
        $sectors = $isChainUsable ? $chain->length() : $entry->sectorCount;
        $allocation = $sectors * MgtGeometry::SECTOR_DATA_LENGTH;

        $declared = $info?->declaredLength;
        if ($declared === null || $declared <= 0 || $declared > $allocation) {
            return $allocation;
        }

        $declaredSectors = (int)ceil($declared / MgtGeometry::SECTOR_DATA_LENGTH);

        return $declaredSectors === $sectors ? $declared : $allocation;
    }
}
