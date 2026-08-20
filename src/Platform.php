<?php

declare(strict_types=1);

namespace ZxFiles;

/**
 * The computer a container belongs to.
 */
enum Platform: string
{
    case ZxSpectrum = 'zx-spectrum';
    case SamCoupe = 'sam-coupe';
    case AmstradCpc = 'amstrad-cpc';
    /** A container that belongs to no particular computer, such as a plain archive. */
    case Generic = 'generic';

    public function label(): string
    {
        return match ($this) {
            self::ZxSpectrum => 'ZX Spectrum',
            self::SamCoupe => 'SAM Coupé',
            self::AmstradCpc => 'Amstrad CPC',
            self::Generic => 'Any computer',
        };
    }
}
