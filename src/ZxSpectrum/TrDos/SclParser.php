<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\Detection;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Media\SectorGeometry;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * SCL is an archive of TR-DOS files, not a disk image: it stores only real files, packed
 * back to back after the catalogue, with no media layout of its own. Nothing here needs a
 * sector image — the data offset simply advances by each file's allocation.
 */
final readonly class SclParser implements ContainerParser
{
    public ContainerFormat $format;

    public const string SIGNATURE = 'SINCLAIR';

    private const int FILES_COUNT_OFFSET = 8;
    private const int CATALOGUE_OFFSET = 9;

    public function __construct(
        private CatalogueEntryReader $entryReader = new CatalogueEntryReader(),
        private SectorGeometry $geometry = new SectorGeometry(256, 16),
    ) {
        $this->format = ContainerFormat::Scl;
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        return $binary->slice(0, strlen(self::SIGNATURE)) === self::SIGNATURE ? $this->detected(Confidence::Certain) : null;
    }

    #[Override]
    public function parse(Binary $binary): TrDosVolume
    {
        if ($this->detect($binary) === null) {
            throw InvalidContainerException::signatureMismatch('SCL', self::SIGNATURE);
        }

        $declaredFilesCount = $binary->byteAt(self::FILES_COUNT_OFFSET);
        $files = $this->readFiles($binary, $declaredFilesCount);

        $usedSectors = 0;
        foreach ($files as $file) {
            $usedSectors += $file->sectorsLength;
        }

        return new TrDosVolume(
            label: '',
            files: $files,
            // SCL carries no information sector, so a standard 80 track disk is assumed.
            diskType: DiskType::DoubleSided80Tracks,
            declaredFilesCount: $declaredFilesCount,
            deletedFilesCount: 0,
            freeSectors: $this->geometry->totalSectors() - $this->geometry->sectorsPerTrack - $usedSectors,
        );
    }

    /**
     * @return list<TrDosFile>
     */
    private function readFiles(Binary $binary, int $declaredFilesCount): array
    {
        $reader = $binary->reader(self::CATALOGUE_OFFSET);
        $dataOffset = self::CATALOGUE_OFFSET + $declaredFilesCount * CatalogueEntryReader::SCL_ENTRY_LENGTH;

        $files = [];
        for ($entry = 0; $entry < $declaredFilesCount; $entry++) {
            $catalogueEntry = $this->entryReader->read($reader, CatalogueEntryReader::SCL_ENTRY_LENGTH);
            if ($catalogueEntry === null) {
                break;
            }

            $files[] = TrDosFile::fromCatalogueEntry(
                $catalogueEntry,
                $binary->sliceAt($dataOffset, $catalogueEntry->dataLength),
            );

            $dataOffset += $catalogueEntry->sectorsLength * $this->geometry->sectorLength;
        }

        return $files;
    }

    private function detected(Confidence $confidence): Detection
    {
        return new Detection(Platform::ZxSpectrum, System::TrDos, ContainerFormat::Scl, $confidence);
    }
}
