<?php

declare(strict_types=1);

namespace ZxFiles;

/**
 * The media or archive format a container is stored in.
 */
enum ContainerFormat: string
{
    case Trd = 'trd';
    case Scl = 'scl';
    case Tap = 'tap';
    case Tzx = 'tzx';
    case Dsk = 'dsk';
    case Tar = 'tar';
    case Fdi = 'fdi';
    case Udi = 'udi';

    public function label(): string
    {
        return match ($this) {
            self::Trd => 'TRD disk image',
            self::Scl => 'SCL disk archive',
            self::Tap => 'TAP tape image',
            self::Tzx => 'TZX tape image',
            self::Dsk => 'DSK disk image',
            self::Tar => 'TAR archive',
            self::Fdi => 'FDI disk image',
            self::Udi => 'UDI disk image',
        };
    }

    public function extension(): string
    {
        return $this->value;
    }
}
