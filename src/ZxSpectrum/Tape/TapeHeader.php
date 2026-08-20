<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

use ZxFiles\ZxSpectrum\SpectrumFileType;
final readonly class TapeHeader
{
    public function __construct(
        public ?SpectrumFileType $type,
        public string $name,
        public int $dataLength,
        public ?int $autoStartLine = null,
        public ?int $variableAreaStart = null,
        public ?int $startAddress = null,
    ) {
    }
}
