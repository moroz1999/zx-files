<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\Binary\ByteSource;

/**
 * FDI keeps the physical structure of a floppy: per track, a list of sectors with their id,
 * size and flags, and an offset to the data of each. That is what lets it hold layouts a
 * plain TRD dump cannot describe — non standard sector ids, mixed sizes, odd sector counts.
 *
 * Header:
 *   0   3  "FDI"
 *   3   1  write protect
 *   4   2  cylinders
 *   6   2  heads
 *   8   2  offset of the description text
 *   10  2  offset of the sector data
 *   12  2  size of the header extension
 * Then one descriptor per track: 4 bytes data offset, 2 reserved, 1 sector count, followed
 * by 7 bytes per sector: cylinder, head, id, size code, flags, and a two byte data offset.
 *
 * @internal
 */
final readonly class FdiImageReader implements MediaImageReader
{
    public const string SIGNATURE = 'FDI';

    private const int CYLINDERS_OFFSET = 4;
    private const int HEADS_OFFSET = 6;
    private const int DATA_OFFSET = 10;
    private const int EXTENSION_OFFSET = 12;
    private const int DESCRIPTORS_OFFSET = 14;
    private const int TRACK_HEADER_LENGTH = 7;
    private const int SECTOR_DESCRIPTOR_LENGTH = 7;

    #[Override]
    public function supports(Binary $binary): bool
    {
        return $binary->slice(0, strlen(self::SIGNATURE)) === self::SIGNATURE;
    }

    #[Override]
    public function read(Binary $binary): SectorImage
    {
        $cylinders = $binary->byteAt(self::CYLINDERS_OFFSET) | $binary->byteAt(self::CYLINDERS_OFFSET + 1) << 8;
        $heads = $binary->byteAt(self::HEADS_OFFSET) | $binary->byteAt(self::HEADS_OFFSET + 1) << 8;
        $dataOffset = $binary->byteAt(self::DATA_OFFSET) | $binary->byteAt(self::DATA_OFFSET + 1) << 8;
        $extension = $binary->byteAt(self::EXTENSION_OFFSET) | $binary->byteAt(self::EXTENSION_OFFSET + 1) << 8;

        $reader = $binary->reader(self::DESCRIPTORS_OFFSET + $extension);
        $tracks = [];
        for ($index = 0, $total = $cylinders * max(1, $heads); $index < $total; $index++) {
            $trackOffset = $reader->readDWord();
            $reader->skip(2);
            $sectorCount = $reader->readByte();

            $sectors = [];
            for ($sector = 0; $sector < $sectorCount; $sector++) {
                // The cylinder and head recorded in a sector header can be anything a
                // protection wrote there, so the position comes from the track order.
                $reader->skip(2);
                $sectorId = $reader->readByte();
                $length = 128 << $reader->readByte();
                $reader->skip(1);
                $offset = $reader->readWord();

                $sectors[$sectorId] = $binary->sliceAt($dataOffset + $trackOffset + $offset, $length);
            }

            // Tracks are stored cylinder by cylinder, alternating heads.
            $tracks[intdiv($index, max(1, $heads)) . ':' . $index % max(1, $heads)] = $sectors;
        }

        return new TrackSectorImage($tracks, $cylinders, max(1, $heads));
    }
}
