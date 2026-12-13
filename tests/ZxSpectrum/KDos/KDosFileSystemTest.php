<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\KDos;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\ContainerReader;
use ZxFiles\Detection\DetectedContainer;
use ZxFiles\Platform;
use ZxFiles\System;
use ZxFiles\Tests\SampleFiles;
use ZxFiles\ZxSpectrum\KDos\KDosFile;
use ZxFiles\ZxSpectrum\KDos\KDosFileSystem;
use ZxFiles\ZxSpectrum\SpectrumFileType;

#[CoversClass(KDosFileSystem::class)]
final class KDosFileSystemTest extends TestCase
{
    private const string SAMPLE = 'K48_Myth.kdi';

    public function testReadsTheDisk(): void
    {
        $disk = $this->read(SampleFiles::binary(self::SAMPLE));

        self::assertSame(Platform::ZxSpectrum, $disk->platform);
        self::assertSame(System::KDos, $disk->system);
        self::assertSame(ContainerFormat::Kdi, $disk->format);
        self::assertSame(Confidence::Certain, $disk->confidence);
        self::assertSame('Empty KDOS', $disk->container->label);
        self::assertCount(10, $disk->files());
    }

    #[DataProvider('diskFiles')]
    public function testFile(int $index, string $name, int $size, string $md5, SpectrumFileType $type, int $parameter): void
    {
        $file = $this->read(SampleFiles::binary(self::SAMPLE))->files()[$index];

        self::assertInstanceOf(KDosFile::class, $file);
        self::assertSame($name, $file->name);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
        self::assertSame($type, $file->type);
        // the autostart line of a program, the load address of code
        self::assertSame($parameter, $file->parameter);
        self::assertFalse($file->isTruncated());
    }

    /**
     * Verified against the image with an independent reader before being written down.
     *
     * @return list<array{index: int, name: string, size: int, md5: string, type: SpectrumFileType, parameter: int}>
     */
    public static function diskFiles(): array
    {
        return [
            ['index' => 0, 'name' => 'AUTO', 'size' => 37, 'md5' => '03acce4e580f110a143b97a27a035da6', 'type' => SpectrumFileType::Program, 'parameter' => 10],
            ['index' => 1, 'name' => 'MYTH', 'size' => 714, 'md5' => 'ad2d4a0e99641d48e629ba0894272b51', 'type' => SpectrumFileType::Program, 'parameter' => 10],
            ['index' => 2, 'name' => 'myth$', 'size' => 6912, 'md5' => 'ed6b1a7ee1350f41c638a1d6ad330c98', 'type' => SpectrumFileType::Code, 'parameter' => 16384],
            ['index' => 3, 'name' => 'mythc0', 'size' => 4236, 'md5' => '4114827fe787e83dd2e9ff688439fe8a', 'type' => SpectrumFileType::Code, 'parameter' => 61300],
            ['index' => 4, 'name' => 'myth-l0', 'size' => 15360, 'md5' => 'a2270b7274a0613dd1c6e82cbce3f90d', 'type' => SpectrumFileType::Code, 'parameter' => 27711],
            ['index' => 9, 'name' => 'myth-l5', 'size' => 33792, 'md5' => '0af2f3e588e990255daf5fe822916af1', 'type' => SpectrumFileType::Code, 'parameter' => 27711],
        ];
    }

    /** K-DOS records no extension: the name is all ten bytes, padded with spaces. */
    public function testNamesCarryNoExtension(): void
    {
        foreach ($this->read(SampleFiles::binary(self::SAMPLE))->files() as $file) {
            self::assertSame('', $file->extension, $file->name);
            self::assertSame($file->name, $file->fullName);
        }
    }

    /** x128 also writes K-DOS disks under the .dsk name; the disk, not the name, decides. */
    public function testAKDosDiskNamedDskIsStillReadAsKDos(): void
    {
        $parser = (new ContainerReader())->detect(SampleFiles::binary(self::SAMPLE), ContainerFormat::Dsk);

        self::assertNotNull($parser);
        self::assertSame(ContainerFormat::Kdi, $parser->format);
    }

    /** A first block past the end of the disk costs that file its contents, not the disk. */
    public function testAFileOffTheDiskIsTruncatedAndTheRestSurvive(): void
    {
        $bytes = file_get_contents(SampleFiles::path(self::SAMPLE));
        $entry = strpos($bytes, "\x00\x00\x00MYTH      ");
        self::assertNotFalse($entry);
        $bytes = substr_replace($bytes, "\xFF\xFF", $entry + 23, 2);

        $files = $this->read(Binary::fromString($bytes))->files();

        self::assertCount(10, $files);
        self::assertTrue($files[1]->isTruncated());
        self::assertSame('03acce4e580f110a143b97a27a035da6', md5($files[0]->contents()));
    }

    /** Garbage where the catalogue should be is no catalogue, never a crash or a hang. */
    public function testAGarbledCatalogueReadsAsNoFiles(): void
    {
        $bytes = file_get_contents(SampleFiles::path(self::SAMPLE));
        $entry = strpos($bytes, "\x00\x00\x00AUTO      ");
        self::assertNotFalse($entry);
        // the whole catalogue (9 sectors of 512 bytes) overwritten with one repeated byte
        $bytes = substr_replace($bytes, str_repeat("\x01", 9 * 512), $entry, 9 * 512);

        self::assertSame([], $this->read(Binary::fromString($bytes))->files());
    }

    private function read(Binary $binary): DetectedContainer
    {
        $reader = new ContainerReader();
        $parser = $reader->detect($binary, ContainerFormat::Kdi);
        self::assertNotNull($parser, 'the disk is not recognised');

        return $reader->read($binary, $parser);
    }
}
