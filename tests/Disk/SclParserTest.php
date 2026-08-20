<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Disk;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\Disk\DiskType;
use ZxFiles\Disk\SclParser;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Tests\SampleFiles;

#[CoversClass(SclParser::class)]
final class SclParserTest extends TestCase
{
    public function testParsesArchive(): void
    {
        $container = (new SclParser())->parse(SampleFiles::binary('b2bf.scl'));

        self::assertCount(3, $container->files);
    }

    #[DataProvider('archiveFiles')]
    public function testArchiveFile(int $index, string $md5, string $fullName, int $size): void
    {
        $file = (new SclParser())->parse(SampleFiles::binary('b2bf.scl'))->files[$index];

        self::assertSame($fullName, $file->fullName());
        self::assertSame($size, $file->dataLength);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{index: int, md5: string, fullName: string, size: int}>
     */
    public static function archiveFiles(): array
    {
        return [
            ['index' => 0, 'md5' => '362957931a24d3072ed6b98028b69dd5', 'fullName' => 'boot.B', 'size' => 20356],
            ['index' => 1, 'md5' => 'ab28f07c4dd35ac645747505734ad8a4', 'fullName' => 'data.C', 'size' => 17152],
            ['index' => 2, 'md5' => '3047e67e70a828834a3ef2eac3ccdeab', 'fullName' => 'splash.C', 'size' => 6912],
        ];
    }

    public function testSynthesizesPlacementAndGeometry(): void
    {
        $disk = (new SclParser())->parse(SampleFiles::binary('b2bf.scl'));

        self::assertSame(DiskType::DoubleSided80Tracks, $disk->type);
        self::assertSame(3, $disk->declaredFilesCount);
        // The first file always starts right after the system track.
        self::assertSame(1, $disk->files[0]->placement->track);
        self::assertSame(0, $disk->files[0]->placement->sector);
        self::assertSame(11, $disk->firstFreeSpace->track);
        self::assertSame(14, $disk->firstFreeSpace->sector);
        self::assertSame(2370, $disk->freeSectors);
    }

    public function testBinaryWithoutSignatureIsRejected(): void
    {
        $this->expectException(InvalidContainerException::class);

        (void)(new SclParser())->parse(Binary::fromString('NOTSCL' . str_repeat("\x00", 100)));
    }
}
