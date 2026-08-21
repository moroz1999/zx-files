<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

/**
 * The 195 byte map every catalogue entry carries, one bit per data sector of the disk.
 *
 * There is no global allocation map anywhere: the map of a file is its own allocation
 * record, and free space is what none of them claims. The bits cover the data area only —
 * the four directory tracks of side 0 are not in it — and run LSB first. Which bit stands
 * for which sector depends on the disk, so the mapping belongs to MgtGeometry.
 */
final readonly class AllocationBitmap
{
    public const int LENGTH = 195;
    /** 1560 bits, which is exactly the data area of the standard 80 track double sided disk. */
    public const int CAPACITY = self::LENGTH * 8;

    private string $bits;

    public function __construct(string $bits)
    {
        $this->bits = str_pad(substr($bits, 0, self::LENGTH), self::LENGTH, "\x00");
    }

    public static function empty(): self
    {
        return new self('');
    }

    public function isSet(int $index): bool
    {
        if ($index < 0 || $index >= self::CAPACITY) {
            return false;
        }

        return (ord($this->bits[$index >> 3]) & 1 << ($index & 7)) !== 0;
    }

    public function contains(SectorAddress $address, MgtGeometry $geometry): bool
    {
        $index = $geometry->bitIndex($address);

        return $index !== null && $this->isSet($index);
    }

    public function count(): int
    {
        $count = 0;
        foreach (str_split($this->bits) as $byte) {
            $count += substr_count(decbin(ord($byte)), '1');
        }

        return $count;
    }

    public function union(self $other): self
    {
        return new self($this->bits | $other->bits);
    }
}
