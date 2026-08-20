<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use ZxFiles\Binary\ByteSource;

/**
 * A disk surface addressable by cylinder, head and sector id.
 *
 * This is the seam between a media image and a file system. FDI and UDI describe the
 * physical layout of a floppy and say nothing about what is recorded on it: the same image
 * may carry TR-DOS, CP/M, IS-DOS, or a layout someone drove out of a VG93 by hand.
 *
 * @internal
 */
interface SectorImage
{
    public int $cylinders { get; }
    public int $heads { get; }

    /**
     * Sector ids present on a track, in the order they were recorded.
     *
     * @return list<int>
     */
    public function sectorIds(int $cylinder, int $head): array;

    public function sector(int $cylinder, int $head, int $sectorId): ?ByteSource;
}
