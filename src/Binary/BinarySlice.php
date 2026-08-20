<?php

declare(strict_types=1);

namespace ZxFiles\Binary;

/**
 * A lazily resolved region of a container binary. Files hold a slice instead of a copy,
 * so extracting a catalogue never duplicates the image in memory.
 */
final readonly class BinarySlice implements ByteSource
{
    public function __construct(
        private Binary $source,
        public int $offset,
        public int $length,
    ) {
    }

    #[\Override]
    public function bytes(): string
    {
        return $this->source->slice($this->offset, $this->length);
    }

    #[\Override]
    public function isTruncated(): bool
    {
        return $this->offset + $this->length > $this->source->length;
    }
}
