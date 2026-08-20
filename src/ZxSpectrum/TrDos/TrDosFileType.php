<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos;

/**
 * TR-DOS file extension, which defines how the catalogue entry fields are interpreted.
 * Any other extension is valid on a real disk and leaves the entry unclassified.
 */
enum TrDosFileType: string
{
    case BasicProgram = 'B';
    case Code = 'C';
    case DataArray = 'D';
    case Print = '#';
}
