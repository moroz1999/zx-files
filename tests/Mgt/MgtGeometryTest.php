<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Mgt;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Mgt\MgtGeometry;
use ZxFiles\Mgt\SectorAddress;

#[CoversClass(MgtGeometry::class)]
final class MgtGeometryTest extends TestCase
{
    /**
     * The directory is four tracks of side 0, and in an image whose sides alternate they are
     * not contiguous. An entry has to be located by sector, never at entry * 256 into the
     * first 20 480 bytes.
     */
    #[DataProvider('directoryEntries')]
    public function testEntryPlacement(int $index, int $cylinder, int $sector, int $offset): void
    {
        $geometry = $this->standard();
        $address = $geometry->entryAddress($index);

        self::assertSame($cylinder, $address->cylinder);
        self::assertSame(0, $address->side);
        self::assertSame($sector, $address->sector);
        self::assertSame($offset, $geometry->entryOffset($index));
    }

    /**
     * @return list<array{index: int, cylinder: int, sector: int, offset: int}>
     */
    public static function directoryEntries(): array
    {
        return [
            ['index' => 0, 'cylinder' => 0, 'sector' => 1, 'offset' => 0],
            ['index' => 1, 'cylinder' => 0, 'sector' => 1, 'offset' => 256],
            ['index' => 19, 'cylinder' => 0, 'sector' => 10, 'offset' => 256],
            ['index' => 20, 'cylinder' => 1, 'sector' => 1, 'offset' => 0],
            ['index' => 79, 'cylinder' => 3, 'sector' => 10, 'offset' => 256],
        ];
    }

    /**
     * The allocation maps cover the data area only: side 0 after the directory tracks, then
     * the whole of side 1. On the standard disk that is 760 + 800 = 1560 bits, exactly the
     * capacity of the 195 byte map.
     */
    #[DataProvider('dataSectors')]
    public function testBitIndex(int $cylinder, int $side, int $sector, ?int $expected): void
    {
        self::assertSame($expected, $this->standard()->bitIndex(new SectorAddress($cylinder, $side, $sector)));
    }

    /**
     * @return list<array{cylinder: int, side: int, sector: int, expected: int|null}>
     */
    public static function dataSectors(): array
    {
        return [
            ['cylinder' => 4, 'side' => 0, 'sector' => 1, 'expected' => 0],
            ['cylinder' => 79, 'side' => 0, 'sector' => 10, 'expected' => 759],
            ['cylinder' => 0, 'side' => 1, 'sector' => 1, 'expected' => 760],
            ['cylinder' => 79, 'side' => 1, 'sector' => 10, 'expected' => 1559],
            // The directory tracks are not in the map.
            ['cylinder' => 3, 'side' => 0, 'sector' => 10, 'expected' => null],
            // Neither is anything off the disk.
            ['cylinder' => 80, 'side' => 0, 'sector' => 1, 'expected' => null],
            ['cylinder' => 4, 'side' => 0, 'sector' => 11, 'expected' => null],
            ['cylinder' => 4, 'side' => 0, 'sector' => 0, 'expected' => null],
        ];
    }

    public function testDataAreaOfEveryShape(): void
    {
        self::assertSame(1560, $this->standard()->dataSectors());
        // A single sided disk has the directory taken off its only side.
        self::assertSame(760, (new MgtGeometry(cylinders: 80, heads: 1))->dataSectors());
        self::assertSame(760, (new MgtGeometry(cylinders: 40, heads: 2))->dataSectors());
        self::assertSame(360, (new MgtGeometry(cylinders: 40, heads: 1))->dataSectors());
    }

    public function testSideOneIsNotAddressableOnASingleSidedDisk(): void
    {
        $geometry = new MgtGeometry(cylinders: 80, heads: 1);

        self::assertNull($geometry->bitIndex(new SectorAddress(0, 1, 1)));
    }

    private function standard(): MgtGeometry
    {
        return new MgtGeometry(cylinders: 80, heads: 2);
    }
}
