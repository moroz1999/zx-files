<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Plus3Dos;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\Binary\ByteSequence;
use ZxFiles\Binary\ByteSource;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\CpM\CpMDirectoryReader;
use ZxFiles\CpM\CpMFile;
use ZxFiles\CpM\DiskParameterBlock;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\Detection;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Media\DskImageReader;
use ZxFiles\Media\DskSectorImage;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * An Amstrad family disk stored as a CPCEMU disk image.
 *
 * A DSK file is only a box of tracks and sectors: the file system inside it may be +3DOS on
 * a Spectrum, or AMSDOS on an Amstrad CPC. Both descend from CP/M 2 and are read the same
 * way, so which one it is comes out of the disk itself — the +3DOS disk specification when
 * present, otherwise the physical sector numbering, which is what separates the formats.
 *
 * Three layers meet here and each stays in its own place: `DskImageReader` turns the image
 * into addressable sectors, `DiskFormat` and `DiskSpecification` say how the file system is
 * laid out on them, and `CpMDirectoryReader` reads the catalogue. This parser only wires
 * them together and maps CP/M allocation blocks onto sectors.
 */
final readonly class DskParser implements ContainerParser
{
    public ContainerFormat $format;

    public function __construct(
        private DskImageReader $imageReader = new DskImageReader(),
        private CpMDirectoryReader $directoryReader = new CpMDirectoryReader(),
    ) {
        $this->format = ContainerFormat::Dsk;
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        if (!$this->imageReader->supports($binary)) {
            return null;
        }

        $image = $this->imageReader->read($binary);
        $identified = $this->identify($image);
        if ($identified === null) {
            // Readable media carrying a file system this parser does not know.
            return null;
        }

        [$format, $specification, $fromSpecification] = $identified;

        return new Detection(
            platform: $format->platform(),
            system: $format->system(),
            format: ContainerFormat::Dsk,
            // A disk specification is written by the system itself. Recognition by sector
            // numbering alone is weaker: it names the format, not what wrote the disk.
            confidence: $fromSpecification ? Confidence::Certain : Confidence::Probable,
        );
    }

    #[Override]
    public function parse(Binary $binary): Plus3DosVolume
    {
        if (!$this->imageReader->supports($binary)) {
            throw InvalidContainerException::signatureMismatch('DSK', DskImageReader::SIGNATURE);
        }

        $image = $this->imageReader->read($binary);
        $identified = $this->identify($image);
        if ($identified === null) {
            throw InvalidContainerException::signatureMismatch('DSK', 'a known Amstrad disk format');
        }

        [$format, $specification] = $identified;
        $parameters = $specification->toParameterBlock($this->firstSectorId($image));
        $blockReader = fn(int $block): ByteSource => $this->readBlock($image, $parameters, $block);
        $directory = Binary::fromString($this->readDirectory($image, $parameters)->bytes());

        $files = [];
        foreach ($this->directoryReader->read($directory, $parameters, $blockReader) as $entry) {
            $files[] = $this->toFile($entry);
        }

        return new Plus3DosVolume(
            label: '',
            files: $files,
            specification: $specification,
            diskFormat: $format,
        );
    }

    private function toFile(CpMFile $entry): Plus3DosFile
    {
        $header = Plus3DosHeader::read(Binary::fromString($entry->data->bytes()));

        return new Plus3DosFile(
            entry: $entry,
            header: $header,
            user: $entry->user,
            data: $entry->data,
        );
    }

    /**
     * Identifies the format of a disk, preferring what the disk says about itself.
     *
     * @return array{DiskFormat, DiskSpecification, bool}|null format, layout, and whether a
     *                                                        disk specification was found
     */
    private function identify(DskSectorImage $image): ?array
    {
        $firstSectorId = $this->firstSectorId($image);
        $firstSector = $image->sector(0, 0, $firstSectorId);
        if ($firstSector === null) {
            return null;
        }

        $byNumbering = DiskFormat::forFirstSectorId($firstSectorId);
        $specification = DiskSpecification::fromFirstSector(Binary::fromString($firstSector->bytes()));

        // On a disk without a specification the first sector holds the directory, and its
        // bytes can pass for one, so the block is trusted only when it agrees with the media.
        $describesThisDisk = $specification !== null
            && $specification->isPlausible()
            && $specification->sectorsPerTrack === count($image->firstSectorIds());

        if ($describesThisDisk) {
            $format = DiskFormat::forDiskType($specification->diskType) ?? $byNumbering;
            if ($format !== null && $format->firstSectorId() === $firstSectorId) {
                return [$format, $specification, true];
            }
        }

        // Otherwise the physical sector numbering is what tells the formats apart.
        return $byNumbering === null ? null : [$byNumbering, $byNumbering->specification(), false];
    }

    private function firstSectorId(DskSectorImage $image): int
    {
        $ids = $image->firstSectorIds();

        return $ids === [] ? 1 : min($ids);
    }

    private function readDirectory(DskSectorImage $image, DiskParameterBlock $parameters): ByteSource
    {
        $blocks = [];
        for ($block = 0; $block < $parameters->directoryBlocks; $block++) {
            $blocks[] = $this->readBlock($image, $parameters, $block);
        }

        return new ByteSequence($blocks);
    }

    /**
     * Allocation blocks are counted from the start of the data area, which begins after the
     * reserved tracks. Sides alternate cylinder by cylinder, and sector ids start wherever
     * the format puts them — 1 on a +3 disk, 0x41 or 0xC1 on Amstrad media.
     */
    private function readBlock(DskSectorImage $image, DiskParameterBlock $parameters, int $block): ByteSource
    {
        $firstLogicalSector = $parameters->reservedTracks * $parameters->sectorsPerTrack
            + $block * $parameters->sectorsPerBlock;

        $parts = [];
        for ($index = 0; $index < $parameters->sectorsPerBlock; $index++) {
            $logicalSector = $firstLogicalSector + $index;
            $logicalTrack = intdiv($logicalSector, $parameters->sectorsPerTrack);
            $sectorId = $parameters->firstSectorId + $logicalSector % $parameters->sectorsPerTrack;

            $track = $parameters->alternatingSides
                ? intdiv($logicalTrack, $parameters->sides)
                : $logicalTrack % $parameters->tracksPerSide;
            $side = $parameters->alternatingSides
                ? $logicalTrack % $parameters->sides
                : intdiv($logicalTrack, $parameters->tracksPerSide);

            $sector = $image->sector($track, $side, $sectorId);
            if ($sector !== null) {
                $parts[] = $sector;
            }
        }

        return new ByteSequence($parts);
    }
}
