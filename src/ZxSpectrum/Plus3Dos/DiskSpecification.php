<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Plus3Dos;

use ZxFiles\Binary\Binary;
use ZxFiles\CpM\DiskParameterBlock;

/**
 * The disk specification +3DOS writes into the first sector of track 0. It describes the
 * whole geometry, so a disk does not have to be one of the standard formats to be readable.
 *
 * Byte 0 identifies the standard formats: 0 is the 180K +3 disk, 1 and 2 are the Amstrad CPC
 * system and data formats, 3 is the 720K PCW disk. Anything else means the block itself is
 * the only description available.
 */
final readonly class DiskSpecification
{
    public const int TYPE_PLUS3_180K = 0;
    public const int TYPE_CPC_SYSTEM = 1;
    public const int TYPE_CPC_DATA = 2;
    public const int TYPE_PCW_720K = 3;

    public function __construct(
        public int $diskType,
        public int $sides,
        public int $tracksPerSide,
        public int $sectorsPerTrack,
        public int $sectorSize,
        public int $reservedTracks,
        public int $blockSize,
        public int $directoryBlocks,
    ) {
    }

    public static function fromFirstSector(Binary $sector): ?self
    {
        $diskType = $sector->byteAt(0);
        $sectorSizeShift = $sector->byteAt(4);
        $blockSizeShift = $sector->byteAt(6);

        $specification = new self(
            diskType: $diskType,
            // Bits 0-1 of the arrangement byte: 0 single sided, 1 and 2 double sided.
            sides: ($sector->byteAt(1) & 0x03) === 0 ? 1 : 2,
            tracksPerSide: $sector->byteAt(2),
            sectorsPerTrack: $sector->byteAt(3),
            sectorSize: 128 << $sectorSizeShift,
            reservedTracks: $sector->byteAt(5),
            blockSize: 128 << $blockSizeShift,
            directoryBlocks: $sector->byteAt(7),
        );

        return $specification->isPlausible() ? $specification : self::standard($diskType);
    }

    /**
     * Known geometries, used when the specification block is absent or damaged.
     */
    public static function standard(int $diskType): ?self
    {
        return match ($diskType) {
            self::TYPE_PLUS3_180K => new self($diskType, 1, 40, 9, 512, 1, 1024, 2),
            self::TYPE_CPC_SYSTEM => new self($diskType, 1, 40, 9, 512, 2, 1024, 2),
            self::TYPE_CPC_DATA => new self($diskType, 1, 40, 9, 512, 0, 1024, 2),
            self::TYPE_PCW_720K => new self($diskType, 2, 80, 9, 512, 1, 2048, 4),
            default => null,
        };
    }

    public function isPlausible(): bool
    {
        return $this->tracksPerSide > 0
            && $this->tracksPerSide <= 100
            && $this->sectorsPerTrack > 0
            && $this->sectorsPerTrack <= 64
            && $this->sectorSize >= 128
            && $this->sectorSize <= 4096
            && $this->blockSize >= 1024
            && $this->blockSize <= 16384
            && $this->directoryBlocks > 0
            && $this->directoryBlocks <= 16
            && $this->reservedTracks < $this->tracksPerSide;
    }

    public function toParameterBlock(int $firstSectorId): DiskParameterBlock
    {
        return new DiskParameterBlock(
            tracksPerSide: $this->tracksPerSide,
            sides: $this->sides,
            sectorsPerTrack: $this->sectorsPerTrack,
            sectorSize: $this->sectorSize,
            reservedTracks: $this->reservedTracks,
            blockSize: $this->blockSize,
            directoryBlocks: $this->directoryBlocks,
            firstSectorId: $firstSectorId,
        );
    }
}
