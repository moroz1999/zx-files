<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\Detection;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Media\ImageLayout;
use ZxFiles\Media\RawImageReader;
use ZxFiles\Media\SectorImage;
use ZxFiles\Platform;

/**
 * A dump of a Didaktik D40 or D80 disk, sector by sector — the same file under either
 * extension, since the two drives differ in how many tracks they reach and in nothing else.
 *
 * Unlike the other headerless dumps here, the length is not the fingerprint: the disk itself
 * records its geometry in the boot sector, and MDOS formats anything from a few tracks to
 * 82 of them. So the boot sector is read first, and the surface is built from what it says.
 */
final readonly class MDosParser implements ContainerParser
{
    public ContainerFormat $format;

    public function __construct(
        ContainerFormat $format = ContainerFormat::D80,
        private MDosFileSystem $fileSystem = new MDosFileSystem(),
    ) {
        $this->format = $format;
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        $image = $this->recognise($binary);
        if ($image === null) {
            return null;
        }

        return new Detection(
            platform: Platform::ZxSpectrum,
            system: $this->fileSystem->system(),
            format: $this->format,
            // "SDOS" in the boot sector is MDOS marking its own disk.
            confidence: Confidence::Certain,
        );
    }

    #[Override]
    public function parse(Binary $binary): MDosVolume
    {
        $image = $this->recognise($binary);
        if ($image === null) {
            throw InvalidContainerException::signatureMismatch($this->format->name, BootSector::MARKER);
        }

        return $this->fileSystem->parse($image);
    }

    /**
     * Reads the boot sector, which is the first sector of the file whatever the geometry is,
     * and builds the surface the disk says it has.
     */
    private function recognise(Binary $binary): ?SectorImage
    {
        $isLongEnough = $binary->length >= MDosGeometry::SYSTEM_SECTORS * MDosGeometry::SECTOR_LENGTH;
        if (!$isLongEnough) {
            return null;
        }

        $boot = BootSector::read(Binary::fromString($binary->slice(0, MDosGeometry::SECTOR_LENGTH)));
        if (!$boot->isSigned || !$boot->isPlausible()) {
            return null;
        }

        $image = $this->imageReader($boot)->read($binary);

        return $this->fileSystem->detect($image) ? $image : null;
    }

    private function imageReader(BootSector $boot): RawImageReader
    {
        return new RawImageReader(
            cylinders: $boot->tracks,
            heads: $boot->sides,
            sectorsPerTrack: $boot->sectorsPerTrack,
            sectorSize: MDosGeometry::SECTOR_LENGTH,
            // A sector is numbered from the start of the disk, side by side along a cylinder.
            layout: ImageLayout::SidesInterleaved,
        );
    }
}
