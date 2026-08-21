<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\MDos;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Tests\SampleFiles;
use ZxFiles\ZxSpectrum\MDos\FileAllocationTable;
use ZxFiles\ZxSpectrum\MDos\MDosGeometry;

#[CoversClass(FileAllocationTable::class)]
final class FileAllocationTableTest extends TestCase
{
    /**
     * Two entries share three bytes, and not the way MS-DOS shares them: the high half of an
     * even entry is the upper half of the middle byte, and the high half of the odd one is
     * its lower half.
     */
    #[DataProvider('packedPairs')]
    public function testReadsThePairPacking(string $bytes, int $even, int $odd): void
    {
        $table = new FileAllocationTable($bytes);

        self::assertSame($even, $table->entry(0));
        self::assertSame($odd, $table->entry(1));
    }

    /**
     * @return list<array{bytes: string, even: int, odd: int}>
     */
    public static function packedPairs(): array
    {
        return [
            ['bytes' => "\xDD\xDD\xDD", 'even' => 0xDDD, 'odd' => 0xDDD],
            ['bytes' => "\x4A\xF0\x10", 'even' => 0xF4A, 'odd' => 0x010],
            ['bytes' => "\x11\x00\x12", 'even' => 0x011, 'odd' => 0x012],
            ['bytes' => "\x07\xF0\x30", 'even' => 0xF07, 'odd' => 0x030],
            ['bytes' => "\x00\x00\x00", 'even' => FileAllocationTable::FREE, 'odd' => FileAllocationTable::FREE],
        ];
    }

    /**
     * The packing restarts in every sector: 341 entries leave half a byte over, so entry 341
     * begins the next sector rather than carrying on from the one before.
     */
    public function testEverySectorStartsItsOwnPacking(): void
    {
        $first = str_repeat("\xDD", MDosGeometry::SECTOR_LENGTH);
        $second = "\x2A\x00\x2B" . str_repeat("\x00", MDosGeometry::SECTOR_LENGTH - 3);
        $table = new FileAllocationTable($first . $second);

        self::assertSame(0xDDD, $table->entry(MDosGeometry::FAT_ENTRIES_PER_SECTOR - 1));
        self::assertSame(0x02A, $table->entry(MDosGeometry::FAT_ENTRIES_PER_SECTOR));
        self::assertSame(0x02B, $table->entry(MDosGeometry::FAT_ENTRIES_PER_SECTOR + 1));
    }

    /** A sector the table cannot describe is not one a file may be read from. */
    public function testSectorsOutsideTheTable(): void
    {
        $table = new FileAllocationTable(str_repeat("\x00", MDosGeometry::SECTOR_LENGTH));

        self::assertSame(FileAllocationTable::RESERVED, $table->entry(-1));
        self::assertSame(FileAllocationTable::RESERVED, $table->entry(MDosGeometry::MAX_SECTORS));
        // Past the bytes it was given, the table reads as free rather than throwing.
        self::assertSame(FileAllocationTable::FREE, $table->entry(MDosGeometry::FAT_ENTRIES_PER_SECTOR));
    }

    public function testEndOfFileCarriesTheBytesOfTheLastSector(): void
    {
        $table = new FileAllocationTable("\x4A\xF0\x10");

        self::assertTrue($table->isEndOfFile($table->entry(0)));
        self::assertFalse($table->isEndOfFile($table->entry(1)));
        // What is above 0xE00 is the length modulo 512: 0xF4A ends a file whose last
        // sector holds 330 bytes of file and 182 of nothing.
        self::assertSame(330, $table->bytesInLastSector($table->entry(0)));
    }

    /** The counts a real disk reports, read off the table of the sample. */
    public function testCountsFreeAndBadSectorsOfTheSample(): void
    {
        $image = SampleFiles::binary('ZX602.d80')->bytes;
        $offset = MDosGeometry::FIRST_FAT_SECTOR * MDosGeometry::SECTOR_LENGTH;
        $table = new FileAllocationTable(
            substr($image, $offset, MDosGeometry::FAT_SECTORS * MDosGeometry::SECTOR_LENGTH),
        );
        $geometry = new MDosGeometry(cylinders: 80, heads: 2, sectorsPerTrack: 9);

        self::assertSame(842, $table->freeSectors($geometry));
        self::assertSame(0, $table->badSectors($geometry));
        // The first fourteen sectors are the system's and no file may have them.
        for ($sector = 0; $sector < MDosGeometry::SYSTEM_SECTORS; $sector++) {
            self::assertSame(FileAllocationTable::RESERVED, $table->entry($sector), "sector $sector");
        }
        // The first file of the disk is one sector long and ends where it starts.
        self::assertSame(0xE00 + 330, $table->entry(MDosGeometry::SYSTEM_SECTORS));
    }
}
