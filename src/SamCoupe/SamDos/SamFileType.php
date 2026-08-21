<?php

declare(strict_types=1);

namespace ZxFiles\SamCoupe\SamDos;

/**
 * File types of SAMDOS and MasterDOS. They continue the numbering of GDOS, whose own types
 * end at 13, so one number is enough to tell a SAM Coupé disk from a DISCiPLE or +D one.
 *
 * Only CODE is confirmed by a sample; the rest of the numbering comes from the SAMDOS
 * documentation. See docs/formats/mgt.md.
 */
enum SamFileType: int
{
    case BasicProgram = 16;
    case NumberArray = 17;
    case StringArray = 18;
    case Code = 19;
    case Screen = 20;
    case Directory = 21;

    public function label(): string
    {
        return match ($this) {
            self::BasicProgram => 'SAM BASIC',
            self::NumberArray => 'number array',
            self::StringArray => 'string array',
            self::Code => 'CODE',
            self::Screen => 'SCREEN$',
            self::Directory => 'MasterDOS subdirectory',
        };
    }

    /**
     * A SAM file begins with a nine byte header repeating what the record already holds. A
     * MasterDOS subdirectory is not a file and has none.
     */
    public function hasSamHeader(): bool
    {
        return $this !== self::Directory;
    }
}
