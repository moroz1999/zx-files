<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

final readonly class TapeBlock
{
    public function __construct(
        public ?TapeBlockType $type,
        public TapeBlockLayout $layout,
        public int $startOffset,
        public int $size,
        public int $dataOffset,
        public int $dataLength,
        public ?int $checksum = null,
    ) {
    }

    public function isHeader(): bool
    {
        return $this->type === TapeBlockType::Header;
    }
}
