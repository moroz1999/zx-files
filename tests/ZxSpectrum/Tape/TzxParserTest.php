<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\Tape;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\ZxSpectrum\Tape\TapeBlockLayout;
use ZxFiles\ZxSpectrum\SpectrumFileType;
use ZxFiles\ZxSpectrum\Tape\TzxParser;
use ZxFiles\Tests\SampleFiles;

#[CoversClass(TzxParser::class)]
final class TzxParserTest extends TestCase
{
    public function testParsesKokotoniWilf(): void
    {
        $container = (new TzxParser())->parse(SampleFiles::binary('Kokotoni Wilf.tzx'));

        self::assertCount(5, $container->files());
    }

    #[DataProvider('kokotoniWilfFiles')]
    public function testKokotoniWilfFile(int $index, string $md5, string $fullName, int $size): void
    {
        $file = (new TzxParser())->parse(SampleFiles::binary('Kokotoni Wilf.tzx'))->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{index: int, md5: string, fullName: string, size: int}>
     */
    public static function kokotoniWilfFiles(): array
    {
        return [
            ['index' => 0, 'md5' => '3cd95ded2c81b29f74cc34525d96db81', 'fullName' => 'kokotoni.B', 'size' => 198],
            ['index' => 1, 'md5' => '0bec52489de87e2c9e4f7de62c259ec7', 'fullName' => 'load.C', 'size' => 255],
            ['index' => 2, 'md5' => 'e298d83914d1c65a6137efd414134e56', 'fullName' => 'data01', 'size' => 6912],
            ['index' => 3, 'md5' => '394f46a66c6b88420cf0ec69f65c077c', 'fullName' => 'data02', 'size' => 39998],
            ['index' => 4, 'md5' => 'f0b4c5ce35c62f33c4ce2f8cf2fec37c', 'fullName' => 'TOP.C', 'size' => 1435],
        ];
    }

    public function testParsesAticAtac(): void
    {
        $container = (new TzxParser())->parse(SampleFiles::binary('AticAtac.tzx'));

        self::assertCount(6, $container->files());
    }

    #[DataProvider('aticAtacFiles')]
    public function testAticAtacFile(int $index, string $md5, string $fullName, int $size): void
    {
        $file = (new TzxParser())->parse(SampleFiles::binary('AticAtac.tzx'))->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{index: int, md5: string, fullName: string, size: int}>
     */
    public static function aticAtacFiles(): array
    {
        return [
            ['index' => 0, 'md5' => '56eac715b75a9d40ef43569c9bb94ba0', 'fullName' => 'ATIC.B', 'size' => 388],
            ['index' => 1, 'md5' => 'ae29b447e706bd270c7eaea8efb67891', 'fullName' => 'ATSP.C', 'size' => 6912],
            ['index' => 2, 'md5' => '4256e098bfb3b2e41146b88419ef044f', 'fullName' => '0.C', 'size' => 30209],
            ['index' => 3, 'md5' => '5805aec2e10898c3ac18c7f0aa41829f', 'fullName' => '1.C', 'size' => 18],
            ['index' => 4, 'md5' => '3406877694691ddd1dfb0aca54681407', 'fullName' => '2.C', 'size' => 1],
            ['index' => 5, 'md5' => 'cdf80b787ce31d16c58b311f7869be2f', 'fullName' => '3.C', 'size' => 2],
        ];
    }

    public function testReadsFormatVersionAndTypedHeaders(): void
    {
        $tape = (new TzxParser())->parse(SampleFiles::binary('Kokotoni Wilf.tzx'));

        self::assertSame('1.00', $tape->formatVersion);
        self::assertSame(SpectrumFileType::Program, $tape->files()[0]->type);
        self::assertSame(SpectrumFileType::Code, $tape->file('load.C')?->type);
        self::assertSame(65100, $tape->file('load.C')?->startAddress);
    }

    public function testTurboBlocksAreReadWithTheirThreeByteLength(): void
    {
        $tape = (new TzxParser())->parse(SampleFiles::binary('Kokotoni Wilf.tzx'));

        $turboBlocks = array_values(array_filter(
            $tape->blocks,
            static fn($block): bool => $block->layout === TapeBlockLayout::Turbo,
        ));

        self::assertCount(2, $turboBlocks);
        self::assertSame(39998, $turboBlocks[1]->dataLength);
    }

    public function testPureDataBlocksAreExtractedInFull(): void
    {
        $tape = (new TzxParser())->parse(SampleFiles::binary('Elite - 48k.tzx'));

        $pureDataBlocks = array_values(array_filter(
            $tape->blocks,
            static fn($block): bool => $block->layout === TapeBlockLayout::PureData,
        ));

        self::assertCount(29, $pureDataBlocks);
        self::assertSame(6233, $pureDataBlocks[1]->dataLength);
        self::assertSame('E L I T E.B', $tape->files()[0]->fullName);
    }

    public function testBinaryWithoutSignatureIsRejected(): void
    {
        $this->expectException(InvalidContainerException::class);

        (void)(new TzxParser())->parse(Binary::fromString('NOTTZX'));
    }
}
