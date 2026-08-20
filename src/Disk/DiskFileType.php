<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

/**
 * TR-DOS file extension, which defines how the catalogue entry fields are interpreted.
 * Any other extension is valid on a real disk and leaves the entry unclassified.
 */
enum DiskFileType: string
{
    case BasicProgram = 'B';
    case Code = 'C';
    case DataArray = 'D';
    case Print = '#';
}
