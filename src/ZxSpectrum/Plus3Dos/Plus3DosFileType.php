<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Plus3Dos;

/**
 * File type declared by a +3DOS header. The values match the ZX Spectrum tape header types.
 */
enum Plus3DosFileType: int
{
    case Program = 0;
    case NumberArray = 1;
    case CharacterArray = 2;
    case Code = 3;
    case Unknown = 255;
}
