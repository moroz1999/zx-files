<?php

declare(strict_types=1);

namespace ZxFiles\Media;

/**
 * The order in which a headerless dump stores the two sides of a disk. Nothing in the file
 * says which one it is, so it is part of how the image is read, not of what it contains.
 */
enum ImageLayout
{
    /** Cylinder by cylinder, sides alternating: the .mgt and .opd order. */
    case SidesInterleaved;
    /** All of side 0, then all of side 1: the .img order. */
    case SidesSequential;

    public function trackIndex(int $cylinder, int $head, int $cylinders, int $heads): int
    {
        return match ($this) {
            self::SidesInterleaved => $cylinder * $heads + $head,
            self::SidesSequential => $head * $cylinders + $cylinder,
        };
    }
}
