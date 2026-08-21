<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

/**
 * The shapes such a disk was formatted in. An image declares none of them, so its length is
 * the only fingerprint — and 409 600 bytes is not conclusive, since 40 tracks of two sides
 * and 80 tracks of one come to the same. Only the catalogue settles that.
 *
 * @internal
 */
enum DiskShape
{
    case DoubleSidedEightyTrack;
    case SingleSidedEightyTrack;
    case DoubleSidedFortyTrack;
    case SingleSidedFortyTrack;

    private const int EIGHTY_TRACKS = 80;
    private const int FORTY_TRACKS = 40;

    /**
     * Shapes an image of this length can have, the common one first.
     *
     * @return list<self>
     */
    public static function forLength(int $length): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn(self $shape): bool => $shape->imageLength() === $length,
        ));
    }

    public function cylinders(): int
    {
        return match ($this) {
            self::DoubleSidedEightyTrack, self::SingleSidedEightyTrack => self::EIGHTY_TRACKS,
            self::DoubleSidedFortyTrack, self::SingleSidedFortyTrack => self::FORTY_TRACKS,
        };
    }

    public function heads(): int
    {
        return match ($this) {
            self::DoubleSidedEightyTrack, self::DoubleSidedFortyTrack => 2,
            self::SingleSidedEightyTrack, self::SingleSidedFortyTrack => 1,
        };
    }

    public function imageLength(): int
    {
        return $this->cylinders()
            * $this->heads()
            * MgtGeometry::SECTORS_PER_TRACK
            * MgtGeometry::SECTOR_LENGTH;
    }
}
