<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\GDos;

/**
 * The 195 byte map every catalogue entry carries, one bit per data sector of the disk.
 *
 * There is no global allocation map anywhere: the map of a file is its own allocation
 * record, and free space is what none of them claims. The bits cover the data area only —
 * the four directory tracks of side 0 are not in it — and run LSB first:
 *
 *   side 0: (cylinder - 4) * 10 + sector - 1
 *   side 1: 760 + cylinder * 10 + sector - 1
 */
final readonly class AllocationBitmap
{
    public const int LENGTH = 195;
    public const int SECTORS = self::LENGTH * 8;
    /** Side 0 tracks 4 to 79, ten sectors each, come first. */
    private const int SIDE_ONE_OFFSET = 760;
    private const int DIRECTORY_TRACKS = 4;
    private const int SECTORS_PER_TRACK = 10;

    public function __construct(private string $bits)
    {
    }

    public static function bitIndex(SectorAddress $address): ?int
    {
        $sector = $address->sector - 1;
        if ($sector < 0 || $sector >= self::SECTORS_PER_TRACK) {
            return null;
        }

        $index = $address->side === 0
            ? ($address->cylinder - self::DIRECTORY_TRACKS) * self::SECTORS_PER_TRACK + $sector
            : self::SIDE_ONE_OFFSET + $address->cylinder * self::SECTORS_PER_TRACK + $sector;

        return $index >= 0 && $index < self::SECTORS ? $index : null;
    }

    public function contains(SectorAddress $address): bool
    {
        $index = self::bitIndex($address);
        if ($index === null) {
            return false;
        }

        return (ord($this->bits[$index >> 3] ?? "\0") & 1 << ($index & 7)) !== 0;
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

    public static function empty(): self
    {
        return new self(str_repeat("\x00", self::LENGTH));
    }
}
