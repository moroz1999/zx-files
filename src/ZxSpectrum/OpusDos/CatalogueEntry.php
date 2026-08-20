<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\OpusDos;

/**
 * One 16 byte Opus DOS catalogue record.
 *
 *   0  2  bytes used in the last block minus one, in bits 0-11; system flags in bits 12-15
 *   2  2  first block
 *   4  2  last block, inclusive
 *   6  10 name
 *
 * All ten trailing bytes are the name. Opus DOS records no file type of its own — what looks
 * like one is the ZX Spectrum header inside the file, or a convention of whoever wrote it.
 */
final readonly class CatalogueEntry
{
    public const int LENGTH = 16;
    public const int NAME_LENGTH = 10;
    /** The record closing a catalogue has this in place of its last block. */
    public const int END_MARKER = 0xFFFF;
    private const int LENGTH_MASK = 0x0FFF;
    private const int FLAGS_SHIFT = 12;

    public function __construct(
        public string $name,
        public int $firstBlock,
        public int $lastBlock,
        public int $lastBlockLength,
        public int $flags,
    ) {
    }

    public static function fromRecord(int $lengthAndFlags, int $firstBlock, int $lastBlock, string $name): self
    {
        return new self(
            name: $name,
            firstBlock: $firstBlock,
            lastBlock: $lastBlock,
            // The field holds one less than the number of bytes used.
            lastBlockLength: ($lengthAndFlags & self::LENGTH_MASK) + 1,
            flags: $lengthAndFlags >> self::FLAGS_SHIFT,
        );
    }

    public function isEndMarker(): bool
    {
        return $this->lastBlock === self::END_MARKER;
    }

    public function size(int $blockSize): int
    {
        return ($this->lastBlock - $this->firstBlock) * $blockSize + $this->lastBlockLength;
    }

    public function blocks(): int
    {
        return $this->lastBlock - $this->firstBlock + 1;
    }
}
