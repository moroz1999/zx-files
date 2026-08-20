<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\Detection;
use ZxFiles\Media\RawSectorImage;
use ZxFiles\Media\SectorAddress;
use ZxFiles\Media\SectorGeometry;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * TRD is a raw dump of a TR-DOS floppy: the catalogue occupies track 0, followed by the
 * disk information sector, and every file is addressed by its own track/sector pair.
 *
 * The same media layout also carries other systems — IS-DOS above all — so a TRD shaped
 * binary alone is not proof of TR-DOS; the catalogue has to agree.
 */
final readonly class TrdParser implements ContainerParser
{
    public ContainerFormat $format;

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
    /** TR-DOS stamps this value in the information sector. */
    private const int TR_DOS_MARKER_OFFSET = 231;
    private const int TR_DOS_MARKER = 0x10;

    public function __construct(private CatalogueEntryReader $entryReader = new CatalogueEntryReader())
    {
        $this->format = ContainerFormat::Trd;
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        if ($binary->length < self::INFORMATION_SECTOR_OFFSET + 256) {
            return null;
        }
        if ($this->readDiskType($binary) === null) {
            return null;
        }

        return $binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::TR_DOS_MARKER_OFFSET) === self::TR_DOS_MARKER
            ? $this->detected(Confidence::Certain)
            : $this->detected(Confidence::Probable);
    }

    #[Override]
    public function parse(Binary $binary): TrDosVolume
    {
        $diskType = $this->readDiskType($binary);
        $geometry = SectorGeometry::betaDisk(
            sides: $diskType?->sides() ?? 2,
            tracks: $diskType?->tracks() ?? 80,
        );
        $freeSectors = $binary->reader(self::INFORMATION_SECTOR_OFFSET + self::FREE_SECTORS_OFFSET);

        return new TrDosVolume(
            label: $this->readLabel($binary),
            files: $this->readFiles($binary, new RawSectorImage($binary, $geometry)),
            diskType: $diskType,
            declaredFilesCount: $binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::FILES_COUNT_OFFSET),
            deletedFilesCount: $binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::DELETED_FILES_OFFSET),
            freeSectors: $freeSectors->readWord(),
        );
    }

    /**
     * @return list<TrDosFile>
     */
    private function readFiles(Binary $binary, RawSectorImage $image): array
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

            $address = $catalogueEntry->address ?? new SectorAddress(0, 0);
            $files[] = TrDosFile::fromCatalogueEntry(
                $catalogueEntry,
                $image->read($address, $catalogueEntry->dataLength),
            );
        }

        return $files;
    }

    private function readDiskType(Binary $binary): ?DiskType
    {
        return DiskType::tryFrom($binary->byteAt(self::INFORMATION_SECTOR_OFFSET + self::DISK_TYPE_OFFSET));
    }

    private function readLabel(Binary $binary): string
    {
        return trim($binary->slice(self::INFORMATION_SECTOR_OFFSET + self::LABEL_OFFSET, self::LABEL_LENGTH));
    }

    private function detected(Confidence $confidence): Detection
    {
        return new Detection(Platform::ZxSpectrum, System::TrDos, ContainerFormat::Trd, $confidence);
    }
}
