<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

/**
 * File type declared by a ROM header block.
 */
enum TapeFileType: int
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
