<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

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
use ZxFiles\SamCoupe\SamDos\SamDosDialect;
use ZxFiles\ZxSpectrum\GDos\GDosDialect;

/**
 * A headerless dump of a DISCiPLE, +D or SAM Coupé disk.
 *
 * There is no signature and no geometry in the file, so the length names the shapes the disk
 * can have and the catalogue decides between them. The two orderings of the same file system
 * differ only in how the sides are stored, and the extension is the only hint there is:
 * `.mgt` alternates the sides cylinder by cylinder, `.img` stores side 0 whole and then
 * side 1. So one parser is registered per ordering, and a single sided disk — where the two
 * are the same file — is settled by the name it was saved under. SAM Coupé images are
 * usually named `.dsk`, but they are ordered like an MGT and are read as one.
 *
 * Which system wrote the disk is not recorded either, so every file system of the family is
 * asked in turn and the types in the catalogue answer.
 */
final readonly class MgtParser implements ContainerParser
{
    public ContainerFormat $format;

    private ImageLayout $layout;

    /** @var list<MgtFileSystem> */
    private array $fileSystems;

    public function __construct(ContainerFormat $format = ContainerFormat::Mgt, MgtFileSystem ...$fileSystems)
    {
        $this->format = $format;
        $this->layout = $format === ContainerFormat::Img
            ? ImageLayout::SidesSequential
            : ImageLayout::SidesInterleaved;
        $this->fileSystems = $fileSystems === [] ? self::defaultFileSystems() : array_values($fileSystems);
    }

    /**
     * @return list<MgtFileSystem>
     */
    public static function defaultFileSystems(): array
    {
        return [
            new MgtFileSystem(new GDosDialect()),
            new MgtFileSystem(new SamDosDialect()),
        ];
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        $recognised = $this->recognise($binary);
        if ($recognised === null) {
            return null;
        }

        [, $fileSystem, $confidence] = $recognised;

        return new Detection(
            platform: $fileSystem->platform(),
            system: $fileSystem->system(),
            format: $this->format,
            confidence: $confidence,
        );
    }

    #[Override]
    public function parse(Binary $binary): MgtVolume
    {
        $recognised = $this->recognise($binary);
        if ($recognised === null) {
            throw InvalidContainerException::signatureMismatch($this->format->name, 'an MGT catalogue');
        }

        [$image, $fileSystem] = $recognised;

        return $fileSystem->parse($image);
    }

    /**
     * Reads the image as every shape its length allows, and asks every file system of the
     * family, keeping the first reading that answers as a disk.
     *
     * @return array{SectorImage, MgtFileSystem, Confidence}|null
     */
    private function recognise(Binary $binary): ?array
    {
        $plausible = null;

        foreach (DiskShape::forLength($binary->length) as $shape) {
            $image = $this->imageReader($shape)->read($binary);
            foreach ($this->fileSystems as $fileSystem) {
                $isRecognised = $fileSystem->detect($image);
                if (!$isRecognised) {
                    continue;
                }

                // The sector chains are what settle an ambiguous length: only the right
                // reading of the tracks lets every file walk to its own end.
                $isConfirmed = $this->isConfirmed($fileSystem->parse($image));
                if ($isConfirmed) {
                    return [$image, $fileSystem, Confidence::Certain];
                }

                $plausible ??= [$image, $fileSystem, Confidence::Probable];
            }
        }

        return $plausible;
    }

    /**
     * Every file agrees with the catalogue: its chain ends where it should and holds exactly
     * the sectors its map claims. No other file system does that by chance.
     *
     * An erased record is left out of it — the space it names has been given away, and what
     * its chain now runs into is somebody else's file.
     */
    private function isConfirmed(MgtVolume $volume): bool
    {
        $files = 0;
        foreach ($volume->files as $file) {
            if ($file->isDeleted) {
                continue;
            }

            if (!$file->isConsistent) {
                return false;
            }
            $files++;
        }

        return $files > 0;
    }

    private function imageReader(DiskShape $shape): RawImageReader
    {
        return new RawImageReader(
            cylinders: $shape->cylinders(),
            heads: $shape->heads(),
            sectorsPerTrack: MgtGeometry::SECTORS_PER_TRACK,
            sectorSize: MgtGeometry::SECTOR_LENGTH,
            layout: $this->layout,
        );
    }
}
