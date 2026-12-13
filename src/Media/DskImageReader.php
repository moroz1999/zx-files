<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use Override;
use ZxFiles\Binary\Binary;

/**
 * Reads the CPCEMU disk image layout, both the original fixed track size variant and the
 * extended one with a per track size table.
 *
 * @internal
 */
final readonly class DskImageReader implements MediaImageReader
{
    public const string SIGNATURE = 'MV - CPC';
    public const string EXTENDED_SIGNATURE = 'EXTENDED CPC DSK File';

    private const int HEADER_LENGTH = 256;
    private const int TRACK_INFO_LENGTH = 256;
    private const int TRACK_COUNT_OFFSET = 0x30;
    private const int SIDE_COUNT_OFFSET = 0x31;
    private const int TRACK_SIZE_OFFSET = 0x32;
    private const int TRACK_SIZE_TABLE_OFFSET = 0x34;
    private const int TRACK_NUMBER_OFFSET = 0x10;
    private const int SIDE_NUMBER_OFFSET = 0x11;
    private const int SECTOR_SIZE_OFFSET = 0x14;
    private const int SECTOR_COUNT_OFFSET = 0x15;
    private const int SECTOR_LIST_OFFSET = 0x18;
    private const int SECTOR_ENTRY_LENGTH = 8;
    private const string TRACK_SIGNATURE = 'Track-Info';

    #[Override]
    public function supports(Binary $binary): bool
    {
        return $this->isExtended($binary)
            || $binary->slice(0, strlen(self::SIGNATURE)) === self::SIGNATURE;
    }

    #[Override]
    public function read(Binary $binary): DskSectorImage
    {
        $extended = $this->isExtended($binary);
        $trackCount = $binary->byteAt(self::TRACK_COUNT_OFFSET);
        $sideCount = max(1, $binary->byteAt(self::SIDE_COUNT_OFFSET));
        $fixedTrackSize = $binary->byteAt(self::TRACK_SIZE_OFFSET) | $binary->byteAt(self::TRACK_SIZE_OFFSET + 1) << 8;

        $tracks = [];
        $offset = self::HEADER_LENGTH;
        // Tracks are stored cylinder by cylinder, alternating sides.
        for ($index = 0, $total = $trackCount * $sideCount; $index < $total; $index++) {
            $trackSize = $extended
                ? $binary->byteAt(self::TRACK_SIZE_TABLE_OFFSET + $index) * 256
                : $fixedTrackSize;
            if ($trackSize === 0) {
                // An unformatted track occupies no space in the image.
                continue;
            }
            if ($binary->slice($offset, strlen(self::TRACK_SIGNATURE)) !== self::TRACK_SIGNATURE) {
                break;
            }

            $track = $this->readTrack($binary, $offset, $extended);
            $tracks[$track->track . ':' . $track->side] = $track;
            $offset += $trackSize;
        }

        return new DskSectorImage($binary, $tracks, $trackCount, $sideCount);
    }

    private function readTrack(Binary $binary, int $trackInfoOffset, bool $extended): DskTrack
    {
        $sectorCount = $binary->byteAt($trackInfoOffset + self::SECTOR_COUNT_OFFSET);
        $declaredSize = 128 << $binary->byteAt($trackInfoOffset + self::SECTOR_SIZE_OFFSET);

        $sectors = [];
        $dataOffset = $trackInfoOffset + self::TRACK_INFO_LENGTH;
        for ($index = 0; $index < $sectorCount; $index++) {
            $entry = $trackInfoOffset + self::SECTOR_LIST_OFFSET + $index * self::SECTOR_ENTRY_LENGTH;
            $sectorId = $binary->byteAt($entry + 2);
            $actualLength = $binary->byteAt($entry + 6) | $binary->byteAt($entry + 7) << 8;
            $length = $extended && $actualLength > 0 ? $actualLength : $declaredSize;

            $sectors[$sectorId] = ['offset' => $dataOffset, 'length' => $length];
            $dataOffset += $length;
        }

        return new DskTrack(
            track: $binary->byteAt($trackInfoOffset + self::TRACK_NUMBER_OFFSET),
            side: $binary->byteAt($trackInfoOffset + self::SIDE_NUMBER_OFFSET),
            sectors: $sectors,
        );
    }

    private function isExtended(Binary $binary): bool
    {
        return $binary->slice(0, strlen(self::EXTENDED_SIGNATURE)) === self::EXTENDED_SIGNATURE;
    }
}
