<?php

declare(strict_types=1);

namespace ZxFiles\Detection;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\FileContainer;
use ZxFiles\FileSystem\FileSystemParser;
use ZxFiles\Media\MediaImageReader;
use ZxFiles\Media\SectorImage;
use ZxFiles\Platform;

/**
 * A disk image whose format says nothing about what is recorded on it.
 *
 * FDI and UDI describe a physical floppy: the file system inside may be TR-DOS, CP/M,
 * IS-DOS, or a layout that answers to nothing. So the media is read first, and the file
 * systems are asked in turn which one recognises the surface.
 */
final readonly class DiskImageParser implements ContainerParser
{
    public ContainerFormat $format;

    /**
     * @param list<FileSystemParser> $fileSystems
     */
    public function __construct(
        private MediaImageReader $media,
        private array $fileSystems,
        ContainerFormat $format,
        private Platform $platform = Platform::ZxSpectrum,
    ) {
        $this->format = $format;
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        [$fileSystem] = $this->recognise($binary);
        if ($fileSystem === null) {
            return null;
        }

        return new Detection(
            platform: $this->platform,
            system: $fileSystem->system(),
            format: $this->format,
            // The image format is proven by its signature; the file system by its own
            // structures, which is as much as a disk can say about itself.
            confidence: Confidence::Certain,
        );
    }

    #[Override]
    public function parse(Binary $binary): FileContainer
    {
        [$fileSystem, $image] = $this->recognise($binary);
        if ($fileSystem === null || $image === null) {
            throw InvalidContainerException::signatureMismatch(
                $this->format->name,
                'a known file system',
            );
        }

        return $fileSystem->parse($image);
    }

    /**
     * Decoding a track image is not cheap, so the surface is read once and handed back
     * along with the file system that claimed it.
     *
     * @return array{FileSystemParser|null, SectorImage|null}
     */
    private function recognise(Binary $binary): array
    {
        if (!$this->media->supports($binary)) {
            return [null, null];
        }

        $image = $this->media->read($binary);
        foreach ($this->fileSystems as $fileSystem) {
            if ($fileSystem->detect($image)) {
                return [$fileSystem, $image];
            }
        }

        return [null, null];
    }
}
