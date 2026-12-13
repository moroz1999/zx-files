<?php

declare(strict_types=1);

namespace ZxFiles;

/**
 * The system that owns the files inside a container: a disk operating system, or the ROM
 * loading scheme in the case of tapes.
 */
enum System: string
{
    case ZxRomTape = 'zx-rom-tape';
    case TrDos = 'tr-dos';
    case IsDos = 'is-dos';
    case Plus3Dos = 'plus3-dos';
    case Amsdos = 'amsdos';
    case CpM = 'cp-m';
    case SamDos = 'sam-dos';
    case MasterDos = 'master-dos';
    case OpusDos = 'opus-dos';
    case GDos = 'g-dos';
    case MDos = 'm-dos';
    case KDos = 'k-dos';
    /** An archive that carries paths of its own instead of a file system. */
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::ZxRomTape => 'ZX ROM tape',
            self::TrDos => 'TR-DOS',
            self::IsDos => 'IS-DOS',
            self::Plus3Dos => '+3DOS',
            self::Amsdos => 'AMSDOS',
            self::CpM => 'CP/M',
            self::SamDos => 'SAMDOS',
            self::MasterDos => 'MasterDOS',
            self::OpusDos => 'Opus DOS',
            self::GDos => 'GDOS',
            self::MDos => 'MDOS',
            self::KDos => 'K-DOS',
            self::None => 'no file system',
        };
    }

    /** Tapes carry no directory structure of their own. */
    public function hasFileSystem(): bool
    {
        return $this !== self::ZxRomTape && $this !== self::None;
    }
}
