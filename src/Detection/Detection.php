<?php

declare(strict_types=1);

namespace ZxFiles\Detection;

use ZxFiles\ContainerFormat;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * What a parser recognised in a binary.
 *
 * Platform and system belong here rather than on the parser, because a container format
 * does not determine them: a DSK image is only a box of tracks and sectors, and the file
 * system inside it may be +3DOS on a Spectrum or AMSDOS on an Amstrad CPC.
 */
final readonly class Detection
{
    public function __construct(
        public Platform $platform,
        public System $system,
        public ContainerFormat $format,
        public Confidence $confidence,
    ) {
    }
}
