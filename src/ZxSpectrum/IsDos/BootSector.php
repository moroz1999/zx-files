<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use ZxFiles\Binary\Binary;

/**
 * Block 0 of an IS-DOS device: the whole geometry, plus where the main catalogue starts.
 *
 *   0   2  reserved
 *   2   8  device name
 *   10  3  "DSK", the IS-DOS marker
 *   18  2  device size in blocks
 *   20  2  first block of the main catalogue
 *   22  1  cylinders
 *   23  1  disk type: bit 0 chooses 40 or 80 tracks, bit 1 one or two sides
 *   24  1  sector size: 1, 2 or 4 for 256, 512 or 1024 bytes
 *   25  1  sectors per track
 *   27  1  checksum of ????_dos.sys
 *   30  2  date
 *   32  32 descriptor of ????_dos.sys
 *   64  16 sector numbering table
 */
final readonly class BootSector
{
    public const string MARKER = 'DSK';
    /** IS-DOS addresses every device in blocks of this size, whatever the sector size is. */
    public const int BLOCK_SIZE = 256;

    private const int NAME_OFFSET = 2;
    private const int NAME_LENGTH = 8;
    private const int MARKER_OFFSET = 10;
    private const int SIZE_OFFSET = 18;
    private const int CATALOGUE_OFFSET = 20;
    private const int CYLINDERS_OFFSET = 22;
    private const int DISK_TYPE_OFFSET = 23;
    private const int SECTOR_SIZE_OFFSET = 24;
    private const int SECTORS_PER_TRACK_OFFSET = 25;
    private const int DATE_OFFSET = 30;
    private const int SECTOR_TABLE_OFFSET = 64;

    /**
     * @param list<int> $sectorIds physical sector id of each sector along a track
     */
    public function __construct(
        public string $deviceName,
        public int $totalBlocks,
        public int $catalogueBlock,
        public int $cylinders,
        public int $tracks,
        public int $sides,
        public int $sectorSize,
        public int $sectorsPerTrack,
        public array $sectorIds,
        public int $date,
    ) {
    }

    public static function read(Binary $block): ?self
    {
        if ($block->slice(self::MARKER_OFFSET, strlen(self::MARKER)) !== self::MARKER) {
            return null;
        }

        $reader = $block->reader(self::SIZE_OFFSET);
        $totalBlocks = $reader->readWord();
        $catalogueBlock = $reader->readWord();
        $cylinders = $reader->readByte();
        $diskType = $reader->readByte();
        $sectorSize = $reader->readByte() * self::BLOCK_SIZE;
        $sectorsPerTrack = $reader->readByte();

        $sectorIds = [];
        for ($index = 0; $index < $sectorsPerTrack; $index++) {
            // The table is numbered from zero, the sectors themselves from one.
            $sectorIds[] = $block->byteAt(self::SECTOR_TABLE_OFFSET + $index) + 1;
        }

        return new self(
            deviceName: trim($block->slice(self::NAME_OFFSET, self::NAME_LENGTH)),
            totalBlocks: $totalBlocks,
            catalogueBlock: $catalogueBlock,
            cylinders: $cylinders,
            tracks: ($diskType & 0x01) !== 0 ? 80 : 40,
            sides: ($diskType & 0x02) !== 0 ? 2 : 1,
            sectorSize: $sectorSize,
            sectorsPerTrack: $sectorsPerTrack,
            sectorIds: $sectorIds,
            date: $block->reader(self::DATE_OFFSET)->readWord(),
        );
    }

    public function blocksPerSector(): int
    {
        return intdiv($this->sectorSize, self::BLOCK_SIZE);
    }

    public function isPlausible(): bool
    {
        return $this->sectorsPerTrack > 0
            && $this->sectorsPerTrack <= 16
            && $this->sectorSize >= self::BLOCK_SIZE
            && $this->totalBlocks > 0
            && $this->catalogueBlock > 0
            && $this->catalogueBlock < $this->totalBlocks;
    }
}
