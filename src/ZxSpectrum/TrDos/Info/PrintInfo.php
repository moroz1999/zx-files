<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos\Info;

final readonly class PrintInfo implements TrDosFileInfo
{
    /** A print file always occupies at least one full 4 KB buffer. */
    public const int MINIMAL_LENGTH = 4096;

    public function __construct(
        public int $number,
        public int $length,
    ) {
    }

    public function declaredLength(): int
    {
        return max($this->length, self::MINIMAL_LENGTH);
    }
}
