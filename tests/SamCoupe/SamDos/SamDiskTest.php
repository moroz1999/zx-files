<?php

declare(strict_types=1);

namespace ZxFiles\Tests\SamCoupe\SamDos;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\ContainerReader;
use ZxFiles\Mgt\AllocationBitmap;
use ZxFiles\Mgt\CatalogueEntry;
use ZxFiles\Mgt\MgtParser;
use ZxFiles\Mgt\MgtVolume;
use ZxFiles\Mgt\SectorAddress;
use ZxFiles\Platform;
use ZxFiles\SamCoupe\SamDos\SamDosDialect;
use ZxFiles\SamCoupe\SamDos\SamFileInfo;
use ZxFiles\SamCoupe\SamDos\SamFileType;
use ZxFiles\System;
use ZxFiles\Tests\SampleFiles;
use ZxFiles\ZxSpectrum\GDos\GDosDialect;
use ZxFiles\ZxSpectrum\GDos\GDosFileType;

/**
 * A SAM Coupé disk is the same image and the same file system as a +D one — only the file
 * types and the length rules are its own, so the sample is read through the same parser.
 */
#[CoversClass(SamDosDialect::class)]
#[CoversClass(SamFileInfo::class)]
final class SamDiskTest extends TestCase
{
    private const string SAMPLE = 'MNEDEMO2.DSK';

    public function testParsesTheDemoDisk(): void
    {
        $volume = $this->volume();

        self::assertCount(1, $volume->files());
        self::assertSame(80, $volume->cylinders);
        self::assertSame(2, $volume->sides);
        self::assertSame(1560, $volume->totalSectors);
        self::assertSame(303, $volume->usedSectors);
        self::assertSame(1257, $volume->freeSectors());
        // SAMDOS records no disk name either.
        self::assertSame('', $volume->label);
        self::assertSame([], $volume->deletedFiles());
    }

    public function testTheFile(): void
    {
        $file = $this->volume()->files()[0];

        self::assertSame('MNEMOdemo2', $file->name);
        self::assertSame('', $file->extension);
        self::assertSame(154363, $file->size);
        self::assertSame('fe2f65620e9b16eca073052c1175bf4d', md5($file->contents()));
        self::assertFalse($file->isTruncated());
        self::assertFalse($file->isDeleted);
        self::assertFalse($file->isProtected);
        self::assertFalse($file->isHidden);
    }

    /**
     * SAM memory is paged in 16K, so a length is a page count and a remainder: nine pages
     * and 6898 bytes, plus the nine byte header, is what the 303 sectors hold.
     */
    public function testTheRecordDeclaresAPagedLength(): void
    {
        $info = $this->volume()->files()[0]->info;

        self::assertInstanceOf(SamFileInfo::class, $info);
        self::assertSame(SamFileType::Code, $info->type);
        self::assertSame(9, $info->pages);
        self::assertSame(6898, $info->modulo);
        self::assertSame(9 * SamFileInfo::PAGE_LENGTH + 6898 + SamFileInfo::HEADER_LENGTH, $info->declaredLength);
        self::assertSame(1, $info->start->page);
        self::assertSame(0x8000, $info->start->address);
        // FF FF FF: the file is loaded, not run.
        self::assertNull($info->execute);
    }

    /** The nine bytes in front of the file repeat what the record already said. */
    public function testTheFileRepeatsTheRecordInItsOwnHeader(): void
    {
        $file = $this->volume()->files()[0];
        $info = $file->info;
        $header = array_values(unpack('C*', substr($file->contents(), 0, SamFileInfo::HEADER_LENGTH)));

        self::assertInstanceOf(SamFileInfo::class, $info);
        self::assertSame($info->type->value, $header[0]);
        self::assertSame($info->modulo, $header[1] | $header[2] << 8);
        self::assertSame($info->start->address, $header[3] | $header[4] << 8);
        self::assertSame($info->pages, $header[7]);
        self::assertSame($info->start->page, $header[8]);
        self::assertSame(154354, strlen($file->payload()));
        self::assertSame('d84374e84995189d1eb7c13b6da960ca', md5($file->payload()));
    }

    /**
     * The map and the chain both hold 303 sectors, while the sector count of the record says
     * 302. The DOS writes the first two as it saves; the count is one field, and on this
     * disk it is wrong — so the file is read to its declared end all the same.
     */
    public function testTheSectorCountOfTheRecordIsOneShort(): void
    {
        $file = $this->volume()->files()[0];

        self::assertSame(302, $file->sectorCount);
        self::assertSame(303, $file->chainedSectors);
        self::assertTrue($file->isChainComplete);
        self::assertTrue($file->isConsistent);
    }

    public function testItIsRecognisedAsASamCoupeDisk(): void
    {
        $detection = (new MgtParser())->detect(SampleFiles::binary(self::SAMPLE));

        self::assertSame(Platform::SamCoupe, $detection?->platform);
        self::assertSame(System::SamDos, $detection?->system);
        // The types are what tell SAMDOS from GDOS; nothing else on the disk does.
        self::assertSame(ContainerFormat::Mgt, $detection?->format);
        self::assertSame(Confidence::Certain, $detection?->confidence);
    }

    /**
     * SAM images are named `.dsk`, which belongs to the +3 as well, and the catalogue of
     * this disk survives being read in the `.img` order — its side 1 is empty. Only the
     * chains settle both, so the reader has to arrive at the `.mgt` ordering.
     */
    public function testTheExtensionDecidesNothing(): void
    {
        $binary = SampleFiles::binary(self::SAMPLE);

        $wrongOrder = (new MgtParser(ContainerFormat::Img))->detect($binary);
        self::assertSame(Confidence::Probable, $wrongOrder?->confidence);

        $detected = (new ContainerReader())->readFile(SampleFiles::path(self::SAMPLE));
        self::assertSame(ContainerFormat::Mgt, $detected->format);
        self::assertSame(System::SamDos, $detected->system);
        self::assertSame(Confidence::Certain, $detected->confidence);
    }

    /**
     * SAMDOS continues the numbering where GDOS stops, and that is the whole of what tells
     * the two apart: nothing else on either disk names the system that wrote it.
     */
    public function testTheTypeNumbersDivideTheTwoSystems(): void
    {
        $samDos = new SamDosDialect();
        $gDos = new GDosDialect();

        $samCode = $this->entry(SamFileType::Code->value);
        self::assertTrue($samDos->claims($samCode));
        self::assertFalse($gDos->claims($samCode));

        $spectrumCode = $this->entry(GDosFileType::Code->value);
        self::assertFalse($samDos->claims($spectrumCode));
        self::assertTrue($gDos->claims($spectrumCode));

        // An erased record kept its name and its map, but no longer its type.
        $erased = $this->entry(GDosFileType::Erased->value);
        self::assertFalse($samDos->claims($erased));
        self::assertFalse($gDos->claims($erased));
        self::assertNull($samDos->info($erased));
    }

    private function entry(int $status): CatalogueEntry
    {
        return new CatalogueEntry(
            status: $status,
            name: str_repeat(' ', CatalogueEntry::NAME_LENGTH),
            sectorCount: 1,
            firstSector: new SectorAddress(cylinder: 4, side: 0, sector: 1),
            bitmap: AllocationBitmap::empty(),
            metadata: Binary::fromString(str_repeat("\x00", CatalogueEntry::METADATA_LENGTH)),
        );
    }

    private function volume(): MgtVolume
    {
        return (new MgtParser())->parse(SampleFiles::binary(self::SAMPLE));
    }
}
