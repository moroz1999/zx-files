<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\IsDos;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\Media\FdiImageReader;
use ZxFiles\Media\UdiImageReader;
use ZxFiles\System;
use ZxFiles\Text\TextDecoder;
use ZxFiles\Tests\SampleFiles;
use ZxFiles\ZxSpectrum\IsDos\IsDosFileSystem;
use ZxFiles\ZxSpectrum\IsDos\IsDosVolume;

#[CoversClass(IsDosFileSystem::class)]
final class IsDosFileSystemTest extends TestCase
{
    private const string FDI_SAMPLE = 'IS-DOS Music Demo v1.02 (1994)(Mickael Helloween)(Ru).fdi';
    private const string UDI_SAMPLE = 'VOZRAZH0.udi';

    public function testReadsTheBootBlock(): void
    {
        $boot = $this->fromFdi()->boot;

        self::assertSame('iS-DOS', $boot->deviceName);
        // 3200 blocks of 256 bytes: an 800K disk.
        self::assertSame(3200, $boot->totalBlocks);
        self::assertSame(4, $boot->catalogueBlock);
        self::assertSame(80, $boot->cylinders);
        self::assertSame(80, $boot->tracks);
        self::assertSame(2, $boot->sides);
        self::assertSame(1024, $boot->sectorSize);
        self::assertSame(5, $boot->sectorsPerTrack);
        // The table is numbered from zero, the sectors on the surface from one.
        self::assertSame([1, 2, 3, 4, 9], $boot->sectorIds);
        self::assertSame(4, $boot->blocksPerSector());
    }

    public function testWalksTheWholeDirectoryTree(): void
    {
        $volume = $this->fromFdi();

        self::assertCount(628, $volume->files());
        self::assertCount(10, $volume->root->files);
        self::assertCount(11, $volume->root->directories);

        $shell = $volume->root->directory('SHELL');
        self::assertInstanceOf(Directory::class, $shell);
        self::assertCount(35, $shell->files);
        self::assertSame('SHELL', $shell->path);

        // IS-DOS nests: the driver directory holds one directory per supported device.
        $drivers = $volume->root->directory('DRIVERS');
        self::assertCount(27, $drivers?->directories ?? []);
        self::assertSame('DRIVERS/AY38910', $drivers?->directories[0]->path);
    }

    #[DataProvider('files')]
    public function testFile(string $path, int $size, string $md5): void
    {
        $file = $this->fromFdi()->root->find($path);

        self::assertInstanceOf(File::class, $file);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{path: string, size: int, md5: string}>
     */
    public static function files(): array
    {
        return [
            ['path' => 'autoexec.bat', 'size' => 218, 'md5' => 'e5952232b8ee5dc7fdad0463ae1b470d'],
            ['path' => 'extent.txt', 'size' => 277, 'md5' => '44ab5ff6ad6ccbcdda4a0a47a662dbe6'],
            ['path' => 'SHELL/cls.com', 'size' => 8, 'md5' => '2e7e56bc6e73ab2f4586c3160abf60bc'],
            ['path' => 'SHELL/copy.com', 'size' => 1940, 'md5' => 'ce59be05e5402166574b9619bb5964b8'],
            ['path' => 'is-mdem0.mus', 'size' => 4484, 'md5' => '9037af389e88bd1f15371674ca78dbf9'],
            // Segmented: its blocks are scattered and joined through a segment table.
            ['path' => 'SHELL/disk.mnu', 'size' => 855, 'md5' => '0290da13410bf63be966065088d5a9a6'],
        ];
    }

    /**
     * cls.com is eight bytes of Z80: clear the screen, set the exit code, return.
     */
    public function testSmallCommandIsReadByteForByte(): void
    {
        $file = $this->fromFdi()->root->find('SHELL/cls.com');

        self::assertInstanceOf(File::class, $file);
        self::assertSame("\xAF\x0E\x73\xD7\xAF\x3E\xF2\xC9", $file->contents());
    }

    /**
     * The two sample disks come in different image formats — a sector list and a raw MFM
     * track dump — yet the same system files must come out byte for byte identical.
     */
    public function testBothImageFormatsYieldTheSameFiles(): void
    {
        $fromFdi = $this->fromFdi()->root->find('SHELL/copy.com');
        $fromUdi = $this->fromUdi()->root->find('SHELL/copy.com');

        self::assertInstanceOf(File::class, $fromFdi);
        self::assertInstanceOf(File::class, $fromUdi);
        self::assertSame($fromFdi->contents(), $fromUdi->contents());
    }

    public function testSegmentedFilesAreJoinedFromTheirRuns(): void
    {
        $volume = $this->fromFdi();

        $segmented = array_values(array_filter($volume->files(), static fn($file): bool => $file->isSegmented));

        self::assertCount(10, $segmented);
        $file = $volume->root->find('SHELL/disk.mnu');
        self::assertInstanceOf(File::class, $file);
        self::assertSame(855, strlen($file->contents()));
    }

    public function testProtectedDiskReadsLikeAnyOther(): void
    {
        $volume = $this->fromUdi();

        self::assertCount(211, $volume->files());
        self::assertCount(7, $volume->root->directories);
        self::assertSame(3200, $volume->boot->totalBlocks);
    }

    /**
     * Names are kept exactly as recorded — they are what a lookup matches on — and the
     * readable form sits beside them.
     */
    public function testRussianNamesAreOfferedInUtf8(): void
    {
        $volume = $this->fromFdi();

        $file = $volume->root->find("RES/\xE6\xE3\xAA\xA5\xAD.tab");
        self::assertInstanceOf(File::class, $file);
        self::assertSame('RES/цукен.tab', $file->displayPath);
        self::assertSame('цукен.tab', $file->displayName);

        // The raw name is still the one on the disk.
        self::assertSame("\xE6\xE3\xAA\xA5\xAD.tab", $file->fullName);
        self::assertSame('iS-DOS', $volume->displayLabel);

        $advertising = $volume->root->directory("\x90\x85\x8A\x8B\x80\x8C\x80");
        self::assertNotNull($advertising, 'the Russian named directory is reachable by its raw name');
    }

    public function testTextFilesConvertToUtf8(): void
    {
        $file = $this->fromFdi()->root->find('autoexec.bat');
        self::assertInstanceOf(File::class, $file);

        $text = (new TextDecoder())->toText($file->contents());

        self::assertStringContainsString('Создание RAM-диска для ZX-128k', $text);
        self::assertStringContainsString("cls\nask Q:RES\\ram.txt", $text);
    }

    public function testDetectsTheFileSystemOnBothImages(): void
    {
        $fileSystem = new IsDosFileSystem();

        self::assertSame(System::IsDos, $fileSystem->system());
        self::assertTrue($fileSystem->detect((new FdiImageReader())->read(SampleFiles::binary(self::FDI_SAMPLE))));
        self::assertTrue($fileSystem->detect((new UdiImageReader())->read(SampleFiles::binary(self::UDI_SAMPLE))));
    }

    private function fromFdi(): IsDosVolume
    {
        return (new IsDosFileSystem())->parse((new FdiImageReader())->read(SampleFiles::binary(self::FDI_SAMPLE)));
    }

    private function fromUdi(): IsDosVolume
    {
        return (new IsDosFileSystem())->parse((new UdiImageReader())->read(SampleFiles::binary(self::UDI_SAMPLE)));
    }
}
