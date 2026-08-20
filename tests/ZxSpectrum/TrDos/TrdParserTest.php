<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\TrDos;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\ZxSpectrum\TrDos\TrDosFileType;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\Platform;
use ZxFiles\System;
use ZxFiles\ZxSpectrum\TrDos\DiskType;
use ZxFiles\ZxSpectrum\TrDos\Info\CodeInfo;
use ZxFiles\ZxSpectrum\TrDos\TrdParser;
use ZxFiles\Tests\SampleFiles;

#[CoversClass(TrdParser::class)]
final class TrdParserTest extends TestCase
{
    public function testParsesDemoDisk(): void
    {
        $container = (new TrdParser())->parse(SampleFiles::binary('size_matters_by_insiders.trd'));

        self::assertCount(8, $container->files());
    }

    #[DataProvider('demoDiskFiles')]
    public function testDemoDiskFile(int $index, string $md5, string $fullName, int $size): void
    {
        $file = (new TrdParser())->parse(SampleFiles::binary('size_matters_by_insiders.trd'))->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{index: int, md5: string, fullName: string, size: int}>
     */
    public static function demoDiskFiles(): array
    {
        return [
            ['index' => 0, 'md5' => '6366804e118112cef73a7cd3ebd72ea0', 'fullName' => 'EFFECT.C', 'size' => 24064],
            ['index' => 1, 'md5' => '524b61cd4c8fcf3935bd16b2e7baed3b', 'fullName' => 'PAGE0.C', 'size' => 7346],
            ['index' => 2, 'md5' => 'dc0e8e18b986ea62ebe24950d073d95c', 'fullName' => 'PAGE1.C', 'size' => 16384],
            ['index' => 3, 'md5' => '9fab2ff468ce30e8e1ba40893a30fd64', 'fullName' => 'PAGE2.C', 'size' => 16384],
            ['index' => 4, 'md5' => 'bb7a816c471898ac8e2b65588f25ee24', 'fullName' => 'PAGE7.C', 'size' => 8738],
            ['index' => 5, 'md5' => '996f38d4b7211370eb4283675e278b31', 'fullName' => 'PAGE4.C', 'size' => 14132],
            ['index' => 6, 'md5' => '1f865055d8b75a10be9b2b658984051a', 'fullName' => 'PAGE6.C', 'size' => 14034],
            ['index' => 7, 'md5' => '61cd05252af0ea9f43dad5a68f77e457', 'fullName' => 'PREVIEW.B', 'size' => 429],
        ];
    }

    public function testParsesInfoDisk(): void
    {
        $container = (new TrdParser())->parse(SampleFiles::binary('E96INFO2.TRD'));

        self::assertCount(2, $container->files());
    }

    #[DataProvider('infoDiskFiles')]
    public function testInfoDiskFile(int $index, string $md5, string $fullName, int $size): void
    {
        $file = (new TrdParser())->parse(SampleFiles::binary('E96INFO2.TRD'))->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{index: int, md5: string, fullName: string, size: int}>
     */
    public static function infoDiskFiles(): array
    {
        return [
            ['index' => 0, 'md5' => '8559c16a433b77bfde6fe72215304196', 'fullName' => 'E96INFO2.B', 'size' => 12544],
            ['index' => 1, 'md5' => '766b0bf9084e48cff41957b072c268a5', 'fullName' => 'boot.B', 'size' => 32],
        ];
    }

    public function testReadsDiskInformationSector(): void
    {
        $disk = (new TrdParser())->parse(SampleFiles::binary('E96INFO2.TRD'));

        self::assertSame(DiskType::DoubleSided80Tracks, $disk->diskType);
        self::assertSame('E96INFO2', $disk->label);
        self::assertSame(2, $disk->declaredFilesCount);
        self::assertSame(0, $disk->deletedFilesCount);
        self::assertSame(2494, $disk->freeSectors);
        self::assertSame(80, $disk->diskType?->tracks());
        self::assertSame(2, $disk->diskType?->sides());
    }

    public function testCodeEntryExposesItsStartAddress(): void
    {
        $disk = (new TrdParser())->parse(SampleFiles::binary('size_matters_by_insiders.trd'));

        $file = $disk->file('EFFECT.C');
        self::assertNotNull($file);
        self::assertSame(TrDosFileType::Code, $file->type);
        self::assertInstanceOf(CodeInfo::class, $file->info);
        self::assertSame(94, $file->sectorsLength);
        self::assertFalse($file->isDeleted);
        self::assertFalse($file->isTruncated());
    }

    public function testUnknownBinaryIsNotAccepted(): void
    {
        self::assertNull((new TrdParser())->detect(Binary::fromString('short')));
        self::assertNotNull((new TrdParser())->detect(SampleFiles::binary('E96INFO2.TRD')));
    }

    public function testDeclaresWhatItParses(): void
    {
        $parser = new TrdParser();
        $detection = $parser->detect(SampleFiles::binary('E96INFO2.TRD'));

        self::assertSame(ContainerFormat::Trd, $parser->format);
        self::assertSame(Platform::ZxSpectrum, $detection?->platform);
        self::assertSame(System::TrDos, $detection?->system);
    }
}
