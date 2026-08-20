<?php

declare(strict_types=1);

namespace ZxFiles\Text;

/**
 * How the bytes of a name or a text file are meant to be read.
 */
enum Charset: string
{
    /** DOS Cyrillic, used by IS-DOS and the Russian software written around it. */
    case Cp866 = 'cp866';
    /** The ZX Spectrum ROM character set: block graphics, user graphics, BASIC keywords. */
    case Sinclair = 'sinclair';

    public function label(): string
    {
        return match ($this) {
            self::Cp866 => 'CP866',
            self::Sinclair => 'ZX Spectrum',
        };
    }
}
