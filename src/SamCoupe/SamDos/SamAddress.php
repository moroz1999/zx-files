<?php

declare(strict_types=1);

namespace ZxFiles\SamCoupe\SamDos;

/**
 * Where something lives in SAM memory: a 16K page and an address inside the window it is
 * paged into. The catalogue records a file's start this way, and its execute address too.
 */
final readonly class SamAddress
{
    public function __construct(
        public int $page,
        public int $address,
    ) {
    }
}
