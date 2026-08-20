<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

use Override;
use ZxFiles\Binary\Binary;

/**
 * TRD is a raw dump of a TR-DOS floppy: the catalogue occupies track 0, followed by the
 * disk information sector, and every file is addressed by its own track/sector pair.
 */
final readonly class TrdParser implements DiskImageParser
{
    public const int CATALOGUE_LENGTH = 2048;
    public const int MAXIMUM_ENTRIES = 128;
    public const int INFORMATION_SECTOR_OFFSET = self::CATALOGUE_LENGTH;

    private const int FIRST_FREE_SECTOR_OFFSET = 225;
    private const int FIRST_FREE_TRACK_OFFSET = 226;
    private const int DISK_TYPE_OFFSET = 227;
    private const int FILES_COUNT_OFFSET = 228;
    private const int FREE_SECTORS_OFFSET = 229;
    private const int DELETED_FILES_OFFSET = 244;
    private const int LABEL_OFFSET = 245;
    private const int LABEL_LENGTH = 8;
    private const int END_OF_CATALOGUE = 0x00;

    public function __construct(
        private CatalogueEntryReader $entryReader = new CatalogueEntryReader(),
        private DiskGeometry $geometry = new DiskGeometry(),
    ) {
    }

    #[Override]
    public function supports(Binary $binary): bool
    {
        if ($binary->length < self::INFORMATION_SECTOR_OFFSET + DiskGeometry::SECTOR_LENGTH) {
            return false;
        }

        return DiskType::tryFrom($binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::DISK_TYPE_OFFSET)) !== null;
    }

    #[Override]
    public function parse(Binary $binary): Disk
    {
        $information = $binary->reader(self::INFORMATION_SECTOR_OFFSET + self::FREE_SECTORS_OFFSET);

        return new Disk(
            type: DiskType::tryFrom($binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::DISK_TYPE_OFFSET)),
            label: $this->readLabel($binary),
            files: $this->readFiles($binary),
            declaredFilesCount: $binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::FILES_COUNT_OFFSET),
            deletedFilesCount: $binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::DELETED_FILES_OFFSET),
            freeSectors: $information->readWord(),
            firstFreeSpace: new DiskPlacement(
                track: $binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::FIRST_FREE_TRACK_OFFSET),
                sector: $binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::FIRST_FREE_SECTOR_OFFSET),
            ),
        );
    }

    /**
     * @return list<DiskFile>
     */
    private function readFiles(Binary $binary): array
    {
        $reader = $binary->reader();
        $files = [];
        for ($entry = 0; $entry < self::MAXIMUM_ENTRIES; $entry++) {
            if ($reader->peekByte() === self::END_OF_CATALOGUE) {
                break;
            }

            $catalogueEntry = $this->entryReader->read($reader, CatalogueEntryReader::TRD_ENTRY_LENGTH);
            if ($catalogueEntry === null) {
                break;
            }

            $placement = $catalogueEntry->placement ?? DiskPlacement::start();
            $files[] = DiskFile::fromCatalogueEntry(
                $catalogueEntry,
                $placement,
                $binary->sliceAt($this->geometry->byteOffset($placement), $catalogueEntry->dataLength),
            );
        }

        return $files;
    }

    private function readLabel(Binary $binary): string
    {
        return trim($binary->slice(self::INFORMATION_SECTOR_OFFSET + self::LABEL_OFFSET, self::LABEL_LENGTH));
    }
}
