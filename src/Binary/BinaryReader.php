<?php

declare(strict_types=1);

namespace ZxFiles\Binary;

/**
 * Cursor over a Binary. Reads advance the offset even past the end of the data,
 * so a malformed structure can never trap a parser in an endless loop.
 */
final class BinaryReader
{
    private int $offset;

    public function __construct(
        private readonly Binary $binary,
        int $offset = 0,
    ) {
        $this->offset = max(0, $offset);
    }

    public function binary(): Binary
    {
        return $this->binary;
    }

    public function offset(): int
    {
        return $this->offset;
    }

    public function seek(int $offset): void
    {
        $this->offset = max(0, $offset);
    }

    public function skip(int $bytes): void
    {
        $this->seek($this->offset + $bytes);
    }

    public function hasMore(): bool
    {
        return $this->offset < $this->binary->length;
    }

    public function remaining(): int
    {
        return max(0, $this->binary->length - $this->offset);
    }

    public function peekByte(int $ahead = 0): int
    {
        return $this->binary->byteAt($this->offset + $ahead);
    }

    public function readByte(): int
    {
        return $this->binary->byteAt($this->offset++);
    }

    public function readWord(): int
    {
        return $this->readByte() | $this->readByte() << 8;
    }

    /** Three-byte little-endian length, used by TZX turbo and pure data blocks. */
    public function readTriplet(): int
    {
        return $this->readByte() | $this->readByte() << 8 | $this->readByte() << 16;
    }

    public function readDWord(): int
    {
        return $this->readByte() | $this->readByte() << 8 | $this->readByte() << 16 | $this->readByte() << 24;
    }

    /** Big-endian word, used by BASIC line numbers. */
    public function readWordBigEndian(): int
    {
        return $this->readByte() << 8 | $this->readByte();
    }

    public function readString(int $length): string
    {
        $string = $this->binary->slice($this->offset, $length);
        $this->skip($length);

        return $string;
    }
}
