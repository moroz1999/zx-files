<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Media;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\Media\FdiImageReader;
use ZxFiles\Media\TrackSectorImage;
use ZxFiles\Media\UdiImageReader;
use ZxFiles\Tests\SampleFiles;

/**
 * FDI and UDI describe a physical floppy and say nothing about what is recorded on it.
 * These tests stay at that level: geometry and sectors, no file system.
 */
#[CoversClass(FdiImageReader::class)]
#[CoversClass(UdiImageReader::class)]
#[CoversClass(TrackSectorImage::class)]
final class DiskImageReaderTest extends TestCase
{
    private const string FDI_SAMPLE = 'IS-DOS Music Demo v1.02 (1994)(Mickael Helloween)(Ru).fdi';
    private const string UDI_SAMPLE = 'VOZRAZH0.udi';

    public function testFdiExposesTheRecordedGeometry(): void
    {
        $image = (new FdiImageReader())->read(SampleFiles::binary(self::FDI_SAMPLE));

        self::assertSame(80, $image->cylinders);
        self::assertSame(2, $image->heads);
        // An 800K IS-DOS disk: five sectors of 1024 bytes, numbered 1 to 4 and 9.
        self::assertSame([1, 2, 3, 4, 9], $image->sectorIds(0, 0));
        self::assertSame([1, 2, 3, 4, 9], $image->sectorIds(79, 1));
        self::assertSame(1024, strlen($image->sector(0, 0, 1)?->bytes() ?? ''));
        self::assertNull($image->sector(0, 0, 5));
    }

    public function testUdiRecoversSectorsFromTheRawTrack(): void
    {
        $image = (new UdiImageReader())->read(SampleFiles::binary(self::UDI_SAMPLE));

        self::assertSame(80, $image->cylinders);
        self::assertSame(2, $image->heads);
        self::assertSame(1024, strlen($image->sector(0, 0, 1)?->bytes() ?? ''));
    }

    /**
     * The copy protection on this disk is an extra sector per track with an id of its own.
     * A raw track image keeps it, which is the point of the format; a file system simply
     * never asks for that id.
     */
    public function testUdiKeepsTheProtectionSectors(): void
    {
        $image = (new UdiImageReader())->read(SampleFiles::binary(self::UDI_SAMPLE));

        $ids = $image->sectorIds(0, 0);
        self::assertSame([1, 2, 3, 4, 9], array_values(array_slice($ids, 0, 5)));
        self::assertCount(6, $ids, 'the track carries one sector beyond the standard five');

        $extra = $ids[5];
        self::assertGreaterThan(9, $extra);
        self::assertSame(512, strlen($image->sector(0, 0, $extra)?->bytes() ?? ''));
        // A different id on another track — that is what the loader checks.
        self::assertNotSame($extra, $image->sectorIds(5, 1)[5]);
    }

    public function testForeignBinariesAreNotClaimed(): void
    {
        $fdi = new FdiImageReader();
        $udi = new UdiImageReader();

        self::assertTrue($fdi->supports(SampleFiles::binary(self::FDI_SAMPLE)));
        self::assertFalse($fdi->supports(SampleFiles::binary(self::UDI_SAMPLE)));
        self::assertTrue($udi->supports(SampleFiles::binary(self::UDI_SAMPLE)));
        self::assertFalse($udi->supports(SampleFiles::binary(self::FDI_SAMPLE)));
        self::assertFalse($fdi->supports(Binary::fromString('nothing here')));
    }
}
