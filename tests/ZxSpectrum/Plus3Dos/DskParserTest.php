<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\Plus3Dos;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\Detection\Confidence;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Platform;
use ZxFiles\System;
use ZxFiles\Tests\SampleFiles;
use ZxFiles\ZxSpectrum\Plus3Dos\DiskSpecification;
use ZxFiles\ZxSpectrum\Plus3Dos\DskParser;
use ZxFiles\ZxSpectrum\Plus3Dos\Plus3DosFile;
use ZxFiles\ZxSpectrum\Plus3Dos\Plus3DosFileType;
use ZxFiles\ZxSpectrum\Plus3Dos\Plus3DosHeader;

#[CoversClass(DskParser::class)]
final class DskParserTest extends TestCase
{
    private const string SAMPLE = 'plus3 games1.dsk';

    public function testParsesCompilationDisk(): void
    {
        $volume = (new DskParser())->parse(SampleFiles::binary(self::SAMPLE));

        self::assertCount(50, $volume->files());
    }

    public function testReadsTheDiskSpecification(): void
    {
        $specification = (new DskParser())->parse(SampleFiles::binary(self::SAMPLE))->specification;

        self::assertSame(DiskSpecification::TYPE_PCW_720K, $specification->diskType);
        self::assertSame(80, $specification->tracksPerSide);
        self::assertSame(2, $specification->sides);
        self::assertSame(9, $specification->sectorsPerTrack);
        self::assertSame(512, $specification->sectorSize);
        self::assertSame(1, $specification->reservedTracks);
        self::assertSame(2048, $specification->blockSize);
        self::assertSame(4, $specification->directoryBlocks);
    }

    #[DataProvider('diskFiles')]
    public function testFile(
        int $index,
        string $fullName,
        int $size,
        string $md5,
        int $payloadLength,
        Plus3DosFileType $type,
    ): void {
        $file = (new DskParser())->parse(SampleFiles::binary(self::SAMPLE))->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
        self::assertSame($payloadLength, strlen($file->payload()));
        self::assertSame($type, $file->header?->type);
    }

    /**
     * @return list<array{index: int, fullName: string, size: int, md5: string, payloadLength: int, type: Plus3DosFileType}>
     */
    public static function diskFiles(): array
    {
        return [
            ['index' => 0, 'fullName' => '00GAMES1.000', 'size' => 128, 'md5' => 'eacf07ab9810845cf956c3b513ff6b6d', 'payloadLength' => 0, 'type' => Plus3DosFileType::Program],
            ['index' => 16, 'fullName' => 'ARKANOID.BAS', 'size' => 256, 'md5' => 'a71d4f9463b1659609f581b7d2eda413', 'payloadLength' => 98, 'type' => Plus3DosFileType::Program],
            ['index' => 34, 'fullName' => 'BIONIC.BAS', 'size' => 1024, 'md5' => 'd77c07e29f7fc27e4c6b0d90947adc4e', 'payloadLength' => 770, 'type' => Plus3DosFileType::Program],
            // Files past 16 KB span several directory entries and must be joined in extent order.
            ['index' => 10, 'fullName' => 'APB_3', 'size' => 33024, 'md5' => 'cb743dd5884c4ee46c3de49830dc80d4', 'payloadLength' => 32886, 'type' => Plus3DosFileType::Code],
            ['index' => 37, 'fullName' => 'BIONIC_3', 'size' => 38912, 'md5' => '39f99271ba341e6f703187cbadf8a9bc', 'payloadLength' => 38709, 'type' => Plus3DosFileType::Code],
            ['index' => 49, 'fullName' => 'SHIPS_2', 'size' => 29824, 'md5' => '9971b8272d52ae56d9a7e306f97aabcb', 'payloadLength' => 29570, 'type' => Plus3DosFileType::Code],
        ];
    }

    /**
     * The +3DOS header carries a checksum over its own first 127 bytes. Every file on the
     * disk passing it means the allocation blocks were mapped onto sectors correctly — a
     * wrong mapping would corrupt exactly those bytes.
     */
    public function testEveryHeaderChecksumHolds(): void
    {
        $volume = (new DskParser())->parse(SampleFiles::binary(self::SAMPLE));

        foreach ($volume->files() as $file) {
            self::assertNotNull($file->header, $file->fullName . ' has no +3DOS header');
            self::assertTrue($file->header->isChecksumValid, $file->fullName . ' has a broken header checksum');
            self::assertLessThanOrEqual($file->size, $file->header->declaredLength, $file->fullName);
        }
    }

    public function testPayloadDropsTheHeader(): void
    {
        $file = (new DskParser())->parse(SampleFiles::binary(self::SAMPLE))->file('BIONIC.BAS');

        self::assertInstanceOf(Plus3DosFile::class, $file);
        self::assertSame($file->header?->dataLength, strlen($file->payload()));
        self::assertSame(substr($file->contents(), Plus3DosHeader::LENGTH, 770), $file->payload());
        // CP/M allocates whole 128 byte records, so the stored file is longer than its data.
        self::assertGreaterThan(strlen($file->payload()), $file->size);
    }

    public function testEverythingSitsInTheRootWhenOnlyUserZeroIsUsed(): void
    {
        $volume = (new DskParser())->parse(SampleFiles::binary(self::SAMPLE));

        self::assertCount(50, $volume->root->files);
        self::assertSame([], $volume->root->directories);
        self::assertSame(0, $volume->files()[0]->user);
    }

    public function testDeclaresWhatItParses(): void
    {
        $parser = new DskParser();
        $detection = $parser->detect(SampleFiles::binary(self::SAMPLE));

        self::assertSame(ContainerFormat::Dsk, $parser->format);
        self::assertSame(Platform::ZxSpectrum, $detection?->platform);
        self::assertSame(System::Plus3Dos, $detection?->system);
        self::assertSame(Confidence::Certain, $detection?->confidence);
    }

    public function testForeignBinaryIsRejected(): void
    {
        $parser = new DskParser();

        self::assertNull($parser->detect(SampleFiles::binary('b2bf.scl')));

        $this->expectException(InvalidContainerException::class);
        (void)$parser->parse(Binary::fromString('not a disk image'));
    }
}
