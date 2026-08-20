<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Media;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Media\SectorAddress;
use ZxFiles\Media\SectorGeometry;

#[CoversClass(SectorAddress::class)]
#[CoversClass(SectorGeometry::class)]
final class SectorAddressTest extends TestCase
{
    public function testAdvancingCarriesIntoTheNextTrack(): void
    {
        $address = new SectorAddress(track: 1, sector: 14);

        $advanced = $address->advance(5, 16);

        self::assertSame(2, $advanced->track);
        self::assertSame(3, $advanced->sector);
    }

    public function testByteOffsetFollowsTheSurfaceLayout(): void
    {
        $geometry = SectorGeometry::betaDisk();

        // Track 0 holds the catalogue, so user data starts one track in.
        self::assertSame(4096, $geometry->byteOffset($geometry->firstDataAddress()));
        self::assertSame(4096 + 256, $geometry->byteOffset(new SectorAddress(1, 1)));
        self::assertSame(2560, $geometry->totalSectors());
        self::assertSame(4, $geometry->sectorsFor(1000));
    }

    public function testGeometryFollowsTheDeclaredDiskShape(): void
    {
        $singleSided40 = SectorGeometry::betaDisk(sides: 1, tracks: 40);

        self::assertSame(640, $singleSided40->totalSectors());
    }
}
