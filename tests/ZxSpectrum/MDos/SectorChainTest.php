<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\MDos;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\ZxSpectrum\MDos\FileAllocationTable;
use ZxFiles\ZxSpectrum\MDos\MDosGeometry;
use ZxFiles\ZxSpectrum\MDos\SectorChain;

#[CoversClass(SectorChain::class)]
final class SectorChainTest extends TestCase
{
    private const int FIRST_DATA_SECTOR = MDosGeometry::SYSTEM_SECTORS;

    public function testWalksAFileToItsEnd(): void
    {
        $table = $this->table([
            14 => 15,
            15 => 16,
            16 => FileAllocationTable::END_OF_FILE + 100,
        ]);

        $chain = SectorChain::read($table, $this->geometry(), self::FIRST_DATA_SECTOR);

        self::assertSame([14, 15, 16], $chain->sectors);
        self::assertTrue($chain->isComplete);
        self::assertSame(100, $chain->lastSectorBytes);
        self::assertSame(2 * MDosGeometry::SECTOR_LENGTH + 100, $chain->storedLength());
    }

    /** A last sector with nothing left over is a full one, not an empty one. */
    public function testAFullLastSector(): void
    {
        $table = $this->table([14 => 15, 15 => FileAllocationTable::END_OF_FILE]);

        $chain = SectorChain::read($table, $this->geometry(), self::FIRST_DATA_SECTOR);

        self::assertSame(0, $chain->lastSectorBytes);
        self::assertSame(2 * MDosGeometry::SECTOR_LENGTH, $chain->storedLength());
    }

    /** A record of a file with no bytes points at a sector the table marks as empty. */
    public function testAnEmptyFile(): void
    {
        $table = $this->table([14 => FileAllocationTable::EMPTY_FILE]);

        $chain = SectorChain::read($table, $this->geometry(), self::FIRST_DATA_SECTOR);

        self::assertSame([], $chain->sectors);
        self::assertTrue($chain->isComplete);
        self::assertSame(0, $chain->storedLength());
    }

    /** A damaged table must not trap the walk: a sector is never visited twice. */
    public function testAChainThatPointsAtItself(): void
    {
        $table = $this->table([14 => 15, 15 => 14]);

        $chain = SectorChain::read($table, $this->geometry(), self::FIRST_DATA_SECTOR);

        self::assertSame([14, 15], $chain->sectors);
        self::assertFalse($chain->isComplete);
        // An unfinished chain is worth what it reached, whole sectors and no tail.
        self::assertSame(2 * MDosGeometry::SECTOR_LENGTH, $chain->storedLength());
    }

    public function testAChainThatLeavesTheDisk(): void
    {
        $geometry = $this->geometry();
        $intoTheSystemArea = $this->table([14 => 15, 15 => 3]);
        $pastTheEnd = $this->table([14 => 15, 15 => $geometry->totalSectors]);

        self::assertSame([14, 15], SectorChain::read($intoTheSystemArea, $geometry, 14)->sectors);
        self::assertSame([14, 15], SectorChain::read($pastTheEnd, $geometry, 14)->sectors);
        self::assertFalse(SectorChain::read($pastTheEnd, $geometry, 14)->isComplete);
    }

    public function testAFirstSectorThatIsNotOnTheDisk(): void
    {
        $chain = SectorChain::read($this->table([]), $this->geometry(), 13);

        self::assertSame([], $chain->sectors);
        self::assertFalse($chain->isComplete);
    }

    /**
     * @param array<int, int> $entries sector number to the entry that follows it
     */
    private function table(array $entries): FileAllocationTable
    {
        $bytes = array_fill(0, MDosGeometry::FAT_SECTORS * MDosGeometry::SECTOR_LENGTH, 0);
        foreach ($entries as $sector => $value) {
            $table = intdiv($sector, MDosGeometry::FAT_ENTRIES_PER_SECTOR);
            $within = $sector % MDosGeometry::FAT_ENTRIES_PER_SECTOR;
            $offset = $table * MDosGeometry::SECTOR_LENGTH + intdiv($within, 2) * 3;

            if ($within % 2 === 0) {
                $bytes[$offset] = $value & 0xFF;
                $bytes[$offset + 1] = ($bytes[$offset + 1] & 0x0F) | ($value >> 8) << 4;
            } else {
                $bytes[$offset + 2] = $value & 0xFF;
                $bytes[$offset + 1] = ($bytes[$offset + 1] & 0xF0) | $value >> 8;
            }
        }

        return new FileAllocationTable(implode('', array_map('chr', $bytes)));
    }

    private function geometry(): MDosGeometry
    {
        return new MDosGeometry(cylinders: 40, heads: 2, sectorsPerTrack: 9);
    }
}
