<?php

declare(strict_types=1);

namespace ZxFiles\Archive\Tar;

/**
 * The type flag of a tar header. Only regular files and directories carry anything this
 * library exposes; the rest are recognised so they can be skipped correctly.
 */
enum TarEntryType: string
{
    case RegularFile = '0';
    case AlternateRegularFile = "\x00";
    case HardLink = '1';
    case SymbolicLink = '2';
    case CharacterDevice = '3';
    case BlockDevice = '4';
    case Directory = '5';
    case Fifo = '6';
    case ContiguousFile = '7';
    case GnuLongName = 'L';
    case PaxExtendedHeader = 'x';
    case PaxGlobalHeader = 'g';

    public function isFile(): bool
    {
        return $this === self::RegularFile
            || $this === self::AlternateRegularFile
            || $this === self::ContiguousFile;
    }
}
