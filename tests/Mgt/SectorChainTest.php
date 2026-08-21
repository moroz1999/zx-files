<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Mgt;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\Media\RawImageReader;
use ZxFiles\Media\SectorImage;
use ZxFiles\Mgt\MgtGeometry;
use ZxFiles\Mgt\SectorAddress;
use ZxFiles\Mgt\SectorChain;

/**
 * A chain is walked on a small single sided disk: six cylinders, of which the first four are
 * the directory, so the data area is cylinders 4 and 5.
 */
#[CoversClass(SectorChain::class)]
final class SectorChainTest extends TestCase
{
    private const int CYLINDERS = 6;
    private const int NEXT_TRACK_OFFSET = 0x1FE;

    public function testFollowsTheChainToItsEnd(): void
    {
        $image = $this->image([
            [4, 1, 4, 2],
            [4, 2, 5, 1],
            [5, 1, 0, 0],
        ]);

        $chain = SectorChain::read($image, $this->geometry(), new SectorAddress(4, 0, 1));

        self::assertTrue($chain->isComplete);
        self::assertSame(3, $chain->length());
        self::assertSame(
            ['4:0:1', '4:0:2', '5:0:1'],
            array_map(static fn(SectorAddress $address): string => $address->key(), $chain->addresses),
        );
    }

    /** A pointer back into the chain is a damaged disk, not a reason to spin forever. */
    public function testStopsOnASectorItHasAlreadyVisited(): void
    {
        $image = $this->image([
            [4, 1, 4, 2],
            [4, 2, 4, 1],
        ]);

        $chain = SectorChain::read($image, $this->geometry(), new SectorAddress(4, 0, 1));

        self::assertFalse($chain->isComplete);
        self::assertSame(2, $chain->length());
    }

    /** The directory tracks are not data, so a pointer into them ends the walk. */
    public function testStopsOutsideTheDataArea(): void
    {
        $image = $this->image([
            [4, 1, 0, 1],
        ]);

        $chain = SectorChain::read($image, $this->geometry(), new SectorAddress(4, 0, 1));

        self::assertFalse($chain->isComplete);
        self::assertSame(1, $chain->length());
    }

    public function testAFirstSectorOffTheDiskYieldsNothing(): void
    {
        $chain = SectorChain::read($this->image([]), $this->geometry(), new SectorAddress(99, 0, 1));

        self::assertFalse($chain->isComplete);
        self::assertSame([], $chain->addresses);
    }

    /**
     * @param list<array{int, int, int, int}> $pointers cylinder and sector, then where it points
     */
    private function image(array $pointers): SectorImage
    {
        $bytes = str_repeat("\x00", self::CYLINDERS * MgtGeometry::SECTORS_PER_TRACK * MgtGeometry::SECTOR_LENGTH);

        foreach ($pointers as [$cylinder, $sector, $nextCylinder, $nextSector]) {
            $offset = $this->sectorOffset($cylinder, $sector) + self::NEXT_TRACK_OFFSET;
            $bytes = substr_replace($bytes, chr($nextCylinder) . chr($nextSector), $offset, 2);
        }

        return $this->reader()->read(Binary::fromString($bytes));
    }

    private function sectorOffset(int $cylinder, int $sector): int
    {
        return ($cylinder * MgtGeometry::SECTORS_PER_TRACK + $sector - 1) * MgtGeometry::SECTOR_LENGTH;
    }

    private function reader(): RawImageReader
    {
        return new RawImageReader(
            cylinders: self::CYLINDERS,
            heads: 1,
            sectorsPerTrack: MgtGeometry::SECTORS_PER_TRACK,
            sectorSize: MgtGeometry::SECTOR_LENGTH,
        );
    }

    private function geometry(): MgtGeometry
    {
        return new MgtGeometry(cylinders: self::CYLINDERS, heads: 1);
    }
}
