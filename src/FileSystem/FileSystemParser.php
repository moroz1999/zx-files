<?php

declare(strict_types=1);

namespace ZxFiles\FileSystem;

use ZxFiles\FileContainer;
use ZxFiles\Media\SectorImage;
use ZxFiles\System;

/**
 * Reads a file system off a disk surface, whatever image format that surface came from.
 *
 * Media and file system are independent: an FDI or UDI image may carry TR-DOS, CP/M, IS-DOS
 * or nothing recognisable at all, so the two are detected separately and combined.
 */
interface FileSystemParser
{
    public function system(): System;

    public function detect(SectorImage $image): bool;

    public function parse(SectorImage $image): FileContainer;
}
