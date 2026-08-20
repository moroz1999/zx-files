<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\Binary\ByteSource;

/**
 * UDI stores what is actually written along a track — the byte stream plus a clock mark map —
 * rather than a list of sectors. Sectors have to be recovered from it the way a controller
 * would: find an id address mark, read the id, then take the data that follows its own mark.
 *
 * That is also why a copy protection survives here: an extra sector with an odd id, a wrong
 * size or a bad CRC is simply part of the track. Reading a file system means asking for the
 * sector ids that system expects and ignoring whatever else was recorded.
 *
 * Header:
 *   0   4  "UDI!"
 *   4   4  file size, without the trailing CRC32
 *   8   1  version
 *   9   1  highest cylinder number
 *   10  1  highest head number
 *   12  4  size of the header extension
 * Then per track: 1 byte type, 2 bytes data length, the data, and one clock bit per byte.
 *
 * @internal
 */
final readonly class UdiImageReader implements MediaImageReader
{
    public const string SIGNATURE = 'UDI!';

    private const int MAX_CYLINDER_OFFSET = 9;
    private const int MAX_HEAD_OFFSET = 10;
    private const int EXTENSION_OFFSET = 12;
    private const int TRACKS_OFFSET = 16;
    private const int ID_ADDRESS_MARK = 0xFE;
    private const int DATA_ADDRESS_MARK = 0xFB;
    private const int DELETED_DATA_ADDRESS_MARK = 0xF8;
    private const string SYNC = "\xA1\xA1";
    /** How far past an id mark the matching data mark may sit. */
    private const int DATA_MARK_SEARCH_WINDOW = 64;

    #[Override]
    public function supports(Binary $binary): bool
    {
        return $binary->slice(0, strlen(self::SIGNATURE)) === self::SIGNATURE;
    }

    #[Override]
    public function read(Binary $binary): SectorImage
    {
        $cylinders = $binary->byteAt(self::MAX_CYLINDER_OFFSET) + 1;
        $heads = $binary->byteAt(self::MAX_HEAD_OFFSET) + 1;
        $extension = $binary->reader(self::EXTENSION_OFFSET)->readDWord();

        $offset = self::TRACKS_OFFSET + $extension;
        $tracks = [];
        for ($cylinder = 0; $cylinder < $cylinders; $cylinder++) {
            for ($head = 0; $head < $heads; $head++) {
                if ($offset >= $binary->length) {
                    break 2;
                }

                $reader = $binary->reader($offset + 1);
                $length = $reader->readWord();
                $dataOffset = $offset + 3;

                $tracks[$cylinder . ':' . $head] = $this->readTrack($binary, $dataOffset, $length);
                // The clock map holds one bit per track byte.
                $offset = $dataOffset + $length + intdiv($length + 7, 8);
            }
        }

        return new TrackSectorImage($tracks, $cylinders, $heads);
    }

    /**
     * Walks a track the way a controller would: every id address mark names a sector, and
     * the data that follows its own mark is that sector's contents.
     *
     * @return array<int, ByteSource>
     */
    private function readTrack(Binary $binary, int $trackOffset, int $length): array
    {
        $track = $binary->slice($trackOffset, $length);
        $idMark = self::SYNC . chr(self::ID_ADDRESS_MARK);

        $sectors = [];
        $offset = 0;
        while (($offset = strpos($track, $idMark, $offset)) !== false) {
            $sectorId = ord($track[$offset + 5] ?? "\0");
            $sectorLength = 128 << ord($track[$offset + 6] ?? "\0");
            $dataOffset = $this->findDataMark($track, $offset + 7);

            $offset += strlen($idMark);
            if ($dataOffset === null) {
                continue;
            }

            // A protection may record an id twice; the first copy along the track wins.
            $sectors[$sectorId] ??= $binary->sliceAt($trackOffset + $dataOffset, $sectorLength);
            $offset = $dataOffset;
        }

        return $sectors;
    }

    private function findDataMark(string $track, int $offset): ?int
    {
        $limit = $offset + self::DATA_MARK_SEARCH_WINDOW;
        foreach ([self::DATA_ADDRESS_MARK, self::DELETED_DATA_ADDRESS_MARK] as $mark) {
            $found = strpos($track, self::SYNC . chr($mark), $offset);
            if ($found !== false && $found <= $limit) {
                return $found + 3;
            }
        }

        return null;
    }
}
