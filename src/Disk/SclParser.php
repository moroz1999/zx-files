<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\Exception\InvalidContainerException;

/**
 * SCL is an archive, not a disk dump: it stores only real files, packed back to back after
 * the catalogue. Track and sector numbers are absent from the entries, so placement is
 * synthesized while walking the catalogue, exactly as TR-DOS would allocate it.
 */
final readonly class SclParser implements DiskImageParser
{
    public const string SIGNATURE = 'SINCLAIR';

    private const int FILES_COUNT_OFFSET = 8;
    private const int CATALOGUE_OFFSET = 9;
    /** SCL has no disk information sector, so the geometry of a standard 80 track disk is assumed. */
    private const DiskType ASSUMED_TYPE = DiskType::DoubleSided80Tracks;

    public function __construct(
        private CatalogueEntryReader $entryReader = new CatalogueEntryReader(),
        private DiskGeometry $geometry = new DiskGeometry(),
    ) {
    }

    #[Override]
    public function supports(Binary $binary): bool
    {
        return $binary->slice(0, strlen(self::SIGNATURE)) === self::SIGNATURE;
    }

    #[Override]
    public function parse(Binary $binary): Disk
    {
        if (!$this->supports($binary)) {
            throw InvalidContainerException::signatureMismatch('SCL', self::SIGNATURE);
        }

        $declaredFilesCount = $binary->byteAt(self::FILES_COUNT_OFFSET);
        $files = $this->readFiles($binary, $declaredFilesCount);

        $firstFreeSpace = DiskPlacement::start();
        $usedSectors = 0;
        foreach ($files as $file) {
            $firstFreeSpace = $firstFreeSpace->advance($file->sectorsLength);
            $usedSectors += $file->sectorsLength;
        }

        return new Disk(
            type: self::ASSUMED_TYPE,
            label: '',
            files: $files,
            declaredFilesCount: $declaredFilesCount,
            deletedFilesCount: 0,
            freeSectors: $this->geometry->totalSectors(self::ASSUMED_TYPE)
                - DiskGeometry::SECTORS_PER_TRACK
                - $usedSectors,
            firstFreeSpace: $firstFreeSpace,
        );
    }

    /**
     * @return list<DiskFile>
     */
    private function readFiles(Binary $binary, int $declaredFilesCount): array
    {
        $reader = $binary->reader(self::CATALOGUE_OFFSET);
        $dataOffset = self::CATALOGUE_OFFSET + $declaredFilesCount * CatalogueEntryReader::SCL_ENTRY_LENGTH;
        $placement = DiskPlacement::start();

        $files = [];
        for ($entry = 0; $entry < $declaredFilesCount; $entry++) {
            $catalogueEntry = $this->entryReader->read($reader, CatalogueEntryReader::SCL_ENTRY_LENGTH);
            if ($catalogueEntry === null) {
                break;
            }

            $files[] = DiskFile::fromCatalogueEntry(
                $catalogueEntry,
                $placement,
                $binary->sliceAt($dataOffset, $catalogueEntry->dataLength),
            );

            $dataOffset += $catalogueEntry->sectorsLength * DiskGeometry::SECTOR_LENGTH;
            $placement = $placement->advance($catalogueEntry->sectorsLength);
        }

        return $files;
    }
}
