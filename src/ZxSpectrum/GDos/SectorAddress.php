<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\GDos;

/**
 * A sector as GDOS addresses it: the side lives in the top bit of the track byte, and
 * sectors are numbered from one.
 */
final readonly class SectorAddress
{
    public const int SIDE_BIT = 0x80;
    public const int TRACK_MASK = 0x7F;

    public function __construct(
        public int $cylinder,
        public int $side,
        public int $sector,
    ) {
    }

    public static function fromBytes(int $trackByte, int $sector): self
    {
        return new self(
            cylinder: $trackByte & self::TRACK_MASK,
            side: ($trackByte & self::SIDE_BIT) !== 0 ? 1 : 0,
            sector: $sector,
        );
    }

    public function isEndOfChain(): bool
    {
        return $this->cylinder === 0 && $this->side === 0 && $this->sector === 0;
    }

    public function key(): string
    {
        return $this->cylinder . ':' . $this->side . ':' . $this->sector;
    }
}
