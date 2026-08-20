<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos;

enum DiskType: int
{
    case DoubleSided80Tracks = 22;
    case DoubleSided40Tracks = 23;
    case SingleSided80Tracks = 24;
    case SingleSided40Tracks = 25;

    public function sides(): int
    {
        return match ($this) {
            self::DoubleSided80Tracks, self::DoubleSided40Tracks => 2,
            self::SingleSided80Tracks, self::SingleSided40Tracks => 1,
        };
    }

    public function tracks(): int
    {
        return match ($this) {
            self::DoubleSided80Tracks, self::SingleSided80Tracks => 80,
            self::DoubleSided40Tracks, self::SingleSided40Tracks => 40,
        };
    }
}
