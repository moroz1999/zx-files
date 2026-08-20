<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\OpusDos;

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
use ZxFiles\ZxSpectrum\OpusDos\OpdParser;
use ZxFiles\ZxSpectrum\OpusDos\OpusVolume;
use ZxFiles\ZxSpectrum\SpectrumFileType;

#[CoversClass(OpdParser::class)]
final class OpdParserTest extends TestCase
{
    private const string SAMPLE = 'outlet11.OPD';

    public function testParsesTheDiskMagazine(): void
    {
        $volume = $this->volume();

        self::assertSame('OUTLET', $volume->label);
        self::assertCount(21, $volume->files());
        self::assertSame(1, $volume->sides);
        // 720 sectors of the image, less the system sector that sits outside the block space.
        self::assertSame(719, $volume->totalBlocks);
        self::assertSame(256, $volume->blockSize);
    }

    #[DataProvider('diskFiles')]
    public function testFile(
        int $index,
        string $name,
        int $size,
        string $md5,
        SpectrumFileType $type,
        int $payload,
    ): void {
        $file = $this->volume()->files()[$index];

        self::assertSame($name, $file->name);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
        self::assertSame($type, $file->header?->type);
        self::assertSame($payload, strlen($file->payload()));
    }

    /**
     * @return list<array{index: int, name: string, size: int, md5: string, type: SpectrumFileType, payload: int}>
     */
    public static function diskFiles(): array
    {
        return [
            ['index' => 0, 'name' => 'CONTENTS', 'size' => 8515, 'md5' => 'c6aecf1973b123b8284f86162c2566a1', 'type' => SpectrumFileType::Program, 'payload' => 8508],
            ['index' => 11, 'name' => 'run', 'size' => 6762, 'md5' => '8340adca190969d312b8a2a41fc25a94', 'type' => SpectrumFileType::Program, 'payload' => 6755],
            ['index' => 4, 'name' => "editorial\xAF", 'size' => 4038, 'md5' => 'eb2b79e279f583835ba8bcb49113a2e6', 'type' => SpectrumFileType::Code, 'payload' => 4031],
        ];
    }

    /**
     * Files occupy contiguous runs of blocks, and the catalogue chains them without a gap
     * until something is deleted. Every declared length must also agree with the header the
     * file carries — that is what proves the block numbering is read correctly.
     */
    public function testEveryFileAgreesWithItsHeader(): void
    {
        $volume = $this->volume();
        $nextBlock = null;

        foreach ($volume->files() as $file) {
            self::assertNotNull($file->header, $file->name . ' has no ZX Spectrum header');
            self::assertSame($file->size - 7, $file->header->dataLength, $file->name);
            self::assertFalse($file->isTruncated(), $file->name);

            if ($nextBlock !== null) {
                self::assertSame($nextBlock, $file->firstBlock, 'files follow one another without a gap');
            }
            $nextBlock = $file->firstBlock + $file->blocks;
        }

        self::assertSame(5, $volume->freeBlocks());
    }

    /**
     * Opus DOS records no file type: all ten trailing bytes of a record are the name. The
     * tenth byte of a name here is 0xAF for every CODE file on the disk, but that is the
     * convention of whoever wrote the disk, not something the file system knows.
     */
    public function testTheNameIsTenBytesAndCarriesNoType(): void
    {
        $volume = $this->volume();

        $code = array_values(array_filter(
            $volume->files(),
            static fn($file): bool => $file->header?->type === SpectrumFileType::Code,
        ));

        self::assertCount(11, $code);
        foreach ($code as $file) {
            self::assertStringEndsWith("\xAF", $file->name);
            self::assertSame('', $file->extension, 'Opus DOS has no extension of its own');
        }
    }

    public function testPayloadDropsTheSaveHeader(): void
    {
        $file = $this->volume()->file('CONTENTS');

        self::assertNotNull($file);
        self::assertSame(substr($file->contents(), 7), $file->payload());
        // The magazine's menu is a BASIC program that starts itself at line 9900.
        self::assertSame(9900, $file->header?->autoStartLine());
    }

    public function testDeclaresWhatItFound(): void
    {
        $parser = new OpdParser();
        $detection = $parser->detect(SampleFiles::binary(self::SAMPLE));

        self::assertSame(ContainerFormat::Opd, $parser->format);
        self::assertSame(Platform::ZxSpectrum, $detection?->platform);
        self::assertSame(System::OpusDos, $detection?->system);
        self::assertSame(Confidence::Certain, $detection?->confidence);
    }

    /** The image length is the fingerprint: there is no header to check. */
    public function testOnlyOpusSizedImagesAreClaimed(): void
    {
        $parser = new OpdParser();

        self::assertNull($parser->detect(Binary::fromString(str_repeat("\x00", 1024))));
        self::assertNull($parser->detect(SampleFiles::binary('b2bf.scl')));
        // Right size, but the catalogue does not describe itself.
        self::assertNull($parser->detect(Binary::fromString(str_repeat("\xE5", OpdParser::SINGLE_SIDED_LENGTH))));

        $this->expectException(InvalidContainerException::class);
        (void)$parser->parse(Binary::fromString('too short'));
    }

    private function volume(): OpusVolume
    {
        return (new OpdParser())->parse(SampleFiles::binary(self::SAMPLE));
    }
}
