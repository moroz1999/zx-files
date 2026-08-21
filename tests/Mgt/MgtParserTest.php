<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Mgt;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\Detection\Confidence;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Mgt\MgtGeometry;
use ZxFiles\Mgt\MgtParser;
use ZxFiles\Mgt\MgtVolume;
use ZxFiles\Platform;
use ZxFiles\System;
use ZxFiles\Tests\SampleFiles;
use ZxFiles\ZxSpectrum\GDos\GDosFileHeader;
use ZxFiles\ZxSpectrum\GDos\GDosFileType;
use ZxFiles\ZxSpectrum\SpectrumFileType;

#[CoversClass(MgtParser::class)]
final class MgtParserTest extends TestCase
{
    private const string SAMPLE = 'Outlet (Issue 014).mgt';
    private const int TRACK_LENGTH = MgtGeometry::SECTORS_PER_TRACK * MgtGeometry::SECTOR_LENGTH;
    private const int CYLINDERS = 80;

    public function testParsesTheDiskMagazine(): void
    {
        $volume = $this->volume();

        self::assertCount(25, $volume->files());
        self::assertSame(80, $volume->cylinders);
        self::assertSame(2, $volume->sides);
        // 1560 data sectors: side 0 without the four directory tracks, then side 1 whole.
        self::assertSame(1560, $volume->totalSectors);
        self::assertSame(364, $volume->usedSectors);
        self::assertSame(1196, $volume->freeSectors());
        // GDOS records no disk name anywhere.
        self::assertSame('', $volume->label);
        self::assertSame([], $volume->deletedFiles());
    }

    #[DataProvider('diskFiles')]
    public function testFile(
        int $index,
        string $name,
        int $size,
        string $md5,
        GDosFileType $type,
        SpectrumFileType $spectrumType,
        int $payload,
    ): void {
        $file = $this->volume()->files()[$index];

        self::assertSame($name, $file->name);
        self::assertSame($name, $file->fullName);
        // GDOS keeps no extension of its own: the name is exactly the ten bytes.
        self::assertSame('', $file->extension);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
        self::assertSame($type, $file->info?->type);
        self::assertSame($spectrumType, $file->info?->header?->type);
        self::assertSame($payload, strlen($file->payload()));
    }

    /**
     * @return list<array{index: int, name: string, size: int, md5: string, type: GDosFileType, spectrumType: SpectrumFileType, payload: int}>
     */
    public static function diskFiles(): array
    {
        return [
            [
                'index' => 0,
                'name' => 'AUTOLOAD',
                'size' => 3976,
                'md5' => 'b932d710d5d6235f6c720c8afa74ac5d',
                'type' => GDosFileType::BasicProgram,
                'spectrumType' => SpectrumFileType::Program,
                'payload' => 3967,
            ],
            [
                'index' => 9,
                'name' => 'MAZE INTRO',
                'size' => 8308,
                'md5' => 'd9c426910ad3d6622d1ce38d38f28758',
                'type' => GDosFileType::BasicProgram,
                'spectrumType' => SpectrumFileType::Program,
                'payload' => 8299,
            ],
            [
                'index' => 13,
                'name' => 'maz      3',
                'size' => 26672,
                'md5' => '0ced30ac1001184893563d339283b834',
                'type' => GDosFileType::Code,
                'spectrumType' => SpectrumFileType::Code,
                'payload' => 26663,
            ],
            [
                'index' => 24,
                'name' => "output   \xAF",
                'size' => 3542,
                'md5' => '8a75b7c8b676fe80682ce8762112a2c5',
                'type' => GDosFileType::Code,
                'spectrumType' => SpectrumFileType::Code,
                'payload' => 3533,
            ],
        ];
    }

    /**
     * GDOS records the same facts twice, which turns into free consistency checks: the
     * sector count against the map, the map against the chain, and the file header against
     * the copy the catalogue keeps.
     */
    public function testEveryFileAgreesWithItsRecord(): void
    {
        foreach ($this->volume()->files() as $file) {
            self::assertFalse($file->isTruncated(), $file->name);
            self::assertTrue($file->isChainComplete, $file->name);
            self::assertTrue($file->isConsistent, $file->name);
            self::assertSame($file->sectorCount, $file->chainedSectors, $file->name);
            self::assertSame(
                $file->sectorCount,
                (int)ceil($file->size / MgtGeometry::SECTOR_DATA_LENGTH),
                $file->name,
            );

            $stored = GDosFileHeader::read(Binary::fromString($file->contents()));
            self::assertEquals($file->info?->header, $stored, $file->name);
        }
    }

    public function testPayloadDropsTheHeader(): void
    {
        $file = $this->volume()->file('AUTOLOAD');

        self::assertNotNull($file);
        self::assertSame(substr($file->contents(), GDosFileHeader::LENGTH), $file->payload());
        // The magazine loads itself from line 3.
        self::assertSame(3, $file->info?->header?->autoStart);
        self::assertTrue($file->info?->header?->hasAutoStart());
        // 0xFFFF is how a program without one is recorded.
        self::assertFalse($this->volume()->files()[10]->info?->header?->hasAutoStart());
    }

    public function testDeclaresWhatItFound(): void
    {
        $parser = new MgtParser();
        $detection = $parser->detect(SampleFiles::binary(self::SAMPLE));

        self::assertSame(ContainerFormat::Mgt, $parser->format);
        self::assertSame(Platform::ZxSpectrum, $detection?->platform);
        self::assertSame(System::GDos, $detection?->system);
        // Nothing signs an MGT; what proves it is a catalogue whose every file walks its
        // own chain to the end.
        self::assertSame(Confidence::Certain, $detection?->confidence);
    }

    /**
     * The same file system in the other order: `.img` stores side 0 whole and then side 1.
     * Only the media layer sees the difference, so the files must come out identical.
     */
    public function testTheSameDiskStoredInImgOrder(): void
    {
        $image = Binary::fromString(self::toImgOrder(SampleFiles::binary(self::SAMPLE)->bytes));
        $parser = new MgtParser(ContainerFormat::Img);

        $detection = $parser->detect($image);
        self::assertSame(ContainerFormat::Img, $detection?->format);
        self::assertSame(Confidence::Certain, $detection?->confidence);

        $files = $parser->parse($image)->files();
        $expected = $this->volume()->files();
        self::assertCount(count($expected), $files);
        foreach ($expected as $index => $file) {
            self::assertSame($file->name, $files[$index]->name);
            self::assertSame($file->contents(), $files[$index]->contents());
        }

        // Read in the wrong order the catalogue survives — those tracks are empty on this
        // disk — but no file reaches the end of its chain.
        self::assertNull((new MgtParser())->detect($image));
    }

    /** The length is the fingerprint: there is no header and no signature to check. */
    public function testOnlyMgtSizedImagesAreClaimed(): void
    {
        $parser = new MgtParser();

        self::assertNull($parser->detect(Binary::fromString(str_repeat("\x00", 1024))));
        self::assertNull($parser->detect(SampleFiles::binary('b2bf.scl')));
        // Right size, but there is no catalogue in it.
        self::assertNull($parser->detect(Binary::fromString(str_repeat("\xE5", self::CYLINDERS * 2 * self::TRACK_LENGTH))));
        // A blank disk cannot identify itself either: every record is zero.
        self::assertNull($parser->detect(Binary::fromString(str_repeat("\x00", self::CYLINDERS * 2 * self::TRACK_LENGTH))));

        $this->expectException(InvalidContainerException::class);
        (void)$parser->parse(Binary::fromString('too short'));
    }

    /** Cylinder by cylinder with the sides alternating becomes side 0 whole, then side 1. */
    private static function toImgOrder(string $mgt): string
    {
        $tracks = str_split($mgt, self::TRACK_LENGTH);

        $reordered = '';
        for ($head = 0; $head < 2; $head++) {
            for ($cylinder = 0; $cylinder < self::CYLINDERS; $cylinder++) {
                $reordered .= $tracks[$cylinder * 2 + $head];
            }
        }

        return $reordered;
    }

    private function volume(): MgtVolume
    {
        return (new MgtParser())->parse(SampleFiles::binary(self::SAMPLE));
    }
}
