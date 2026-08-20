<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum;

/**
 * The four file types the ZX Spectrum ROM knows. Tape headers, +3DOS headers and the header
 * Opus DOS writes on SAVE all use the same numbering.
 */
enum SpectrumFileType: int
{
    case Program = 0;
    case NumberArray = 1;
    case CharacterArray = 2;
    case Code = 3;

    public function extension(): string
    {
        return match ($this) {
            self::Program => 'B',
            self::Code => 'C',
            self::NumberArray, self::CharacterArray => '',
        };
    }
}
