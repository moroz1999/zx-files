<?php

declare(strict_types=1);

namespace ZxFiles\Detection;

/**
 * How firmly a container was recognised. A signature is proof; a plausible structure or a
 * matching geometry is not, because several systems share the same media layout.
 */
enum Confidence: int
{
    case Probable = 1;
    case Certain = 2;
}
