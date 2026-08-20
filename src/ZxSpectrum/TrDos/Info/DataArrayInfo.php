<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos\Info;

final readonly class DataArrayInfo implements TrDosFileInfo
{
    public function __construct(public int $length)
    {
    }

    public function declaredLength(): int
    {
        return $this->length;
    }
}
