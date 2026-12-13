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
    case Opd = 'opd';
    case Mgt = 'mgt';
    case D80 = 'd80';
    case Img = 'img';
    case Kdi = 'kdi';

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
            self::Opd => 'OPD disk image',
            self::Mgt => 'MGT disk image',
            self::D80 => 'D40/D80 disk image',
            self::Img => 'IMG disk image',
            self::Kdi => 'KDI disk image',
        };
    }

    public function extension(): string
    {
        return $this->value;
    }

    /**
     * Recognises a file name extension, including the alternatives a format is also known by.
     */
    public static function fromExtension(string $extension): ?self
    {
        $extension = strtolower($extension);

        return self::tryFrom($extension) ?? match ($extension) {
            // Opus images are published under either name.
            'opu' => self::Opd,
            'edsk' => self::Dsk,
            // The same image under either drive's name: D40 reaches 40 tracks, D80 eighty.
            'd40' => self::D80,
            default => null,
        };
    }
}
