<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use ZxFiles\Binary\Binary;

/**
 * Where a segmented file lives: a count byte followed by one three byte record per run —
 * two bytes of starting block, one byte of block count.
 */
final readonly class SegmentTable
{
    private const int RECORD_LENGTH = 3;
    private const int MAXIMUM_SEGMENTS = 85;

    /**
     * @param list<array{block: int, blocks: int}> $segments
     */
    public function __construct(public array $segments)
    {
    }

    public static function read(Binary $block): self
    {
        $reader = $block->reader();
        $count = min($reader->readByte(), self::MAXIMUM_SEGMENTS);

        $segments = [];
        for ($index = 0; $index < $count; $index++) {
            $start = $reader->readWord();
            $blocks = $reader->readByte();
            if ($blocks === 0) {
                continue;
            }
            $segments[] = ['block' => $start, 'blocks' => $blocks];
        }

        return new self($segments);
    }

    public function totalBlocks(): int
    {
        return array_sum(array_column($this->segments, 'blocks'));
    }
}
