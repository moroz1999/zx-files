<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\MDos;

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
use ZxFiles\ZxSpectrum\MDos\BootSector;
use ZxFiles\ZxSpectrum\MDos\MDosFileType;
use ZxFiles\ZxSpectrum\MDos\MDosGeometry;
use ZxFiles\ZxSpectrum\MDos\MDosParser;
use ZxFiles\ZxSpectrum\MDos\MDosVolume;
use ZxFiles\ZxSpectrum\SpectrumFileType;

#[CoversClass(MDosParser::class)]
final class MDosParserTest extends TestCase
{
    private const string SAMPLE = 'ZX602.d80';

    public function testParsesTheDisk(): void
    {
        $volume = $this->volume();

        self::assertCount(56, $volume->files());
        // MDOS names its disks, and keeps a number beside the name so two of the same name
        // can be told apart.
        self::assertSame('ZX602', $volume->label);
        self::assertSame(1, $volume->id);
        self::assertSame(80, $volume->tracks);
        self::assertSame(2, $volume->sides);
        self::assertSame(9, $volume->sectorsPerTrack);
        self::assertSame(1440, $volume->totalSectors);
        self::assertSame(842, $volume->freeSectors);
        self::assertSame(431104, $volume->freeBytes());
        self::assertSame(0, $volume->badSectors);
    }

    #[DataProvider('diskFiles')]
    public function testFile(
        int $index,
        string $fullName,
        int $size,
        string $md5,
        ?MDosFileType $type,
        ?int $startAddress,
        ?int $autoStartLine,
        int $sectorCount,
    ): void {
        $file = $this->volume()->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
        self::assertSame($type, $file->type);
        self::assertSame($startAddress, $file->startAddress());
        self::assertSame($autoStartLine, $file->autoStartLine());
        self::assertSame($sectorCount, $file->sectorCount);
    }

    /**
     * @return list<array{index: int, fullName: string, size: int, md5: string, type: ?MDosFileType, startAddress: ?int, autoStartLine: ?int, sectorCount: int}>
     */
    public static function diskFiles(): array
    {
        return [
            [
                'index' => 0,
                'fullName' => 'Skusobny T.B',
                'size' => 330,
                'md5' => 'c79ee29b3ec5fb486b56bf89df328b30',
                'type' => MDosFileType::Code,
                'startAddress' => 24304,
                'autoStartLine' => null,
                'sectorCount' => 1,
            ],
            [
                'index' => 1,
                'fullName' => 'ZX602.B',
                'size' => 16135,
                'md5' => '0affc3874f5729bed97ae3a443ce081f',
                'type' => MDosFileType::Code,
                'startAddress' => 40000,
                'autoStartLine' => null,
                'sectorCount' => 32,
            ],
            [
                // A letter MDOS does not know: the program that wrote it made one up.
                'index' => 15,
                'fullName' => "Beze_jm\x82na.T",
                'size' => 2581,
                'md5' => 'ff427131975751fe1fabe197570494da',
                'type' => null,
                'startAddress' => 28600,
                'autoStartLine' => null,
                'sectorCount' => 6,
            ],
            [
                'index' => 30,
                'fullName' => 'dtpexport.P',
                'size' => 8652,
                'md5' => '798f7efe9ac27b3b6484ea63ce743aff',
                'type' => MDosFileType::BasicProgram,
                'startAddress' => null,
                'autoStartLine' => 1,
                'sectorCount' => 17,
            ],
            [
                // A program that does not start itself records line zero.
                'index' => 31,
                'fullName' => 'run.P',
                'size' => 371,
                'md5' => 'f409adba6d515c52ff2942d7b444ba0e',
                'type' => MDosFileType::BasicProgram,
                'startAddress' => null,
                'autoStartLine' => null,
                'sectorCount' => 1,
            ],
        ];
    }

    /**
     * The record says how long a file is and the FAT says where its sectors are; the mark
     * that ends a chain says how much of the last sector is file. All three have to agree.
     */
    public function testEveryFileAgreesWithItsRecord(): void
    {
        foreach ($this->volume()->files() as $file) {
            self::assertFalse($file->isTruncated(), $file->fullName);
            self::assertTrue($file->isChainComplete, $file->fullName);
            self::assertTrue($file->isConsistent, $file->fullName);
            self::assertSame(
                $file->sectorCount,
                (int)ceil($file->size / MDosGeometry::SECTOR_LENGTH),
                $file->fullName,
            );
            self::assertGreaterThanOrEqual(MDosGeometry::SYSTEM_SECTORS, $file->firstSector, $file->fullName);
        }
    }

    /** The name is ten bytes and the type is one letter, shown after a dot. */
    public function testNameAndExtension(): void
    {
        $file = $this->volume()->file('ZX602.B');

        self::assertNotNull($file);
        self::assertSame('ZX602', $file->name);
        self::assertSame('B', $file->extension);
        // Every file MDOS saves may be read, written, erased and deleted.
        self::assertTrue($file->attributes->isReadable);
        self::assertTrue($file->attributes->isWritable);
        self::assertFalse($file->attributes->isHidden);
        self::assertFalse($file->isDeleted);
    }

    /**
     * A record holds what the ZX Spectrum header would: for a BASIC program the length is
     * the program with its variables, and the second word is the program alone.
     */
    public function testABasicProgramKnowsItsLengthWithoutVariables(): void
    {
        $program = $this->volume()->file('dtpexport.P');
        $code = $this->volume()->file('ZX602.B');

        self::assertNotNull($program);
        self::assertNotNull($code);
        self::assertSame(8652, $program->size);
        self::assertSame(1728, $program->programLength());
        self::assertSame(SpectrumFileType::Program, $program->type?->spectrumType());
        // Anything that is not a program records nothing there.
        self::assertNull($code->programLength());
        self::assertSame(SpectrumFileType::Code, $code->type?->spectrumType());
    }

    public function testDeclaresWhatItFound(): void
    {
        $parser = new MDosParser();
        $detection = $parser->detect(SampleFiles::binary(self::SAMPLE));

        self::assertSame(ContainerFormat::D80, $parser->format);
        self::assertSame(Platform::ZxSpectrum, $detection?->platform);
        self::assertSame(System::MDos, $detection?->system);
        // The disk signs itself: MDOS writes "SDOS" into the boot sector.
        self::assertSame(Confidence::Certain, $detection?->confidence);
    }

    /** Nothing but a signed boot sector is claimed, and nothing else claims one. */
    public function testOnlyMDosDisksAreClaimed(): void
    {
        $parser = new MDosParser();

        self::assertNull($parser->detect(Binary::fromString(str_repeat("\x00", 1024))));
        self::assertNull($parser->detect(SampleFiles::binary('Outlet (Issue 014).mgt')));
        self::assertNull($parser->detect(SampleFiles::binary('plus3 games1.dsk')));
        self::assertNull($parser->detect(SampleFiles::binary('E96INFO2.TRD')));
        // The right size and the right geometry, but the disk does not sign itself.
        self::assertNull($parser->detect(Binary::fromString(str_repeat("\x00", 737280))));

        $this->expectException(InvalidContainerException::class);
        (void)$parser->parse(Binary::fromString('too short'));
    }

    /**
     * The geometry is the disk's own business: MDOS records it in the boot sector and formats
     * anything from a few tracks to eighty. Moving the sample's tracks apart must change
     * nothing as long as the boot sector says where they are.
     */
    public function testTheBootSectorDecidesTheGeometry(): void
    {
        $image = SampleFiles::binary(self::SAMPLE)->bytes;
        $boot = BootSector::read(Binary::fromString(substr($image, 0, MDosGeometry::SECTOR_LENGTH)));

        self::assertTrue($boot->isSigned);
        self::assertTrue($boot->isPlausible());
        self::assertSame(80, $boot->tracks);
        self::assertSame(9, $boot->sectorsPerTrack);
        self::assertTrue($boot->isDoubleStep);

        // A disk that claims more tracks than a drive ever had is not one.
        $image[178] = "\xFF";
        self::assertNull((new MDosParser())->detect(Binary::fromString($image)));
    }

    private function volume(): MDosVolume
    {
        return (new MDosParser())->parse(SampleFiles::binary(self::SAMPLE));
    }
}
