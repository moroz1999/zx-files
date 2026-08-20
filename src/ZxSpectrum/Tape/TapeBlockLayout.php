<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

/**
 * How a data block is stored inside its container. TAP knows only standard blocks; TZX adds
 * turbo blocks with a three byte length, and pure data blocks that carry no ROM framing at all.
 */
enum TapeBlockLayout
{
    case Standard;
    case Turbo;
    case PureData;

    public function lengthSize(): int
    {
        return match ($this) {
            self::Standard => 2,
            self::Turbo, self::PureData => 3,
        };
    }

    /** ROM framing is a leading flag byte and a trailing XOR checksum around the payload. */
    public function hasRomFraming(): bool
    {
        return $this !== self::PureData;
    }
}
