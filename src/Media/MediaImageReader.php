<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use ZxFiles\Binary\Binary;

/**
 * Turns a disk image file into an addressable surface.
 *
 * @internal
 */
interface MediaImageReader
{
    public function supports(Binary $binary): bool;

    public function read(Binary $binary): SectorImage;
}
