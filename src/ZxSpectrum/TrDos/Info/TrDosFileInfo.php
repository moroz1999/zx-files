<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos\Info;

/**
 * Extension-specific part of a TR-DOS catalogue entry.
 */
interface TrDosFileInfo
{
    /** Length of the payload the entry declares, before sector rounding. */
    public function declaredLength(): int;
}
