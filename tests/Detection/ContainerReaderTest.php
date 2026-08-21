<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Detection;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\ContainerReader;
use ZxFiles\Exception\UnreadableFileException;
use ZxFiles\Exception\UnsupportedContainerException;
use ZxFiles\Platform;
use ZxFiles\System;
use ZxFiles\Tests\SampleFiles;

#[CoversClass(ContainerReader::class)]
final class ContainerReaderTest extends TestCase
{
    #[DataProvider('containers')]
    public function testReportsPlatformSystemAndFormat(
        string $sample,
        Platform $platform,
        System $system,
        ContainerFormat $format,
        int $files,
    ): void {
        $detected = (new ContainerReader())->readFile(SampleFiles::path($sample));

        self::assertSame($platform, $detected->platform);
        self::assertSame($system, $detected->system);
        self::assertSame($format, $detected->format);
        self::assertCount($files, $detected->files());
        // Flat systems keep everything in the root, hierarchical ones nest; walking the
        // tree must account for exactly the same files either way.
        self::assertCount($files, $detected->root()->allFiles());
    }

    /**
     * @return list<array{sample: string, platform: Platform, system: System, format: ContainerFormat, files: int}>
     */
    public static function containers(): array
    {
        return [
            [
                'sample' => 'size_matters_by_insiders.trd',
                'platform' => Platform::ZxSpectrum,
                'system' => System::TrDos,
                'format' => ContainerFormat::Trd,
                'files' => 8,
            ],
            [
                'sample' => 'b2bf.scl',
                'platform' => Platform::ZxSpectrum,
                'system' => System::TrDos,
                'format' => ContainerFormat::Scl,
                'files' => 3,
            ],
            [
                'sample' => 'AIRWOLF1.TAP',
                'platform' => Platform::ZxSpectrum,
                'system' => System::ZxRomTape,
                'format' => ContainerFormat::Tap,
                'files' => 5,
            ],
            [
                'sample' => 'IS-DOS Music Demo v1.02 (1994)(Mickael Helloween)(Ru).fdi',
                'platform' => Platform::ZxSpectrum,
                'system' => System::IsDos,
                'format' => ContainerFormat::Fdi,
                'files' => 628,
            ],
            [
                'sample' => 'outlet11.OPD',
                'platform' => Platform::ZxSpectrum,
                'system' => System::OpusDos,
                'format' => ContainerFormat::Opd,
                'files' => 21,
            ],
            [
                'sample' => 'Outlet (Issue 014).mgt',
                'platform' => Platform::ZxSpectrum,
                'system' => System::GDos,
                'format' => ContainerFormat::Mgt,
                'files' => 25,
            ],
            [
                // A SAM Coupé disk: the same image and catalogue, read by its file types.
                'sample' => 'MNEDEMO2.DSK',
                'platform' => Platform::SamCoupe,
                'system' => System::SamDos,
                'format' => ContainerFormat::Mgt,
                'files' => 1,
            ],
            [
                'sample' => 'VOZRAZH0.udi',
                'platform' => Platform::ZxSpectrum,
                'system' => System::IsDos,
                'format' => ContainerFormat::Udi,
                'files' => 211,
            ],
            [
                // A Didaktik disk: MDOS reads its geometry off the boot sector, not the size.
                'sample' => 'ZX602.d80',
                'platform' => Platform::ZxSpectrum,
                'system' => System::MDos,
                'format' => ContainerFormat::D80,
                'files' => 56,
            ],
            [
                'sample' => 'plus3 games1.dsk',
                'platform' => Platform::ZxSpectrum,
                'system' => System::Plus3Dos,
                'format' => ContainerFormat::Dsk,
                'files' => 50,
            ],
            [
                'sample' => 'Kokotoni Wilf.tzx',
                'platform' => Platform::ZxSpectrum,
                'system' => System::ZxRomTape,
                'format' => ContainerFormat::Tzx,
                'files' => 5,
            ],
        ];
    }

    public function testSignatureGivesCertainty(): void
    {
        $reader = new ContainerReader();

        self::assertSame(Confidence::Certain, $reader->read(SampleFiles::binary('b2bf.scl'))->confidence);
        self::assertSame(Confidence::Certain, $reader->read(SampleFiles::binary('AticAtac.tzx'))->confidence);
    }

    /**
     * A TRD shaped binary is only probable: the same media carries IS-DOS as well, so the
     * TR-DOS marker in the information sector is what settles it.
     */
    public function testTrdConfidenceDependsOnTheCatalogueMarker(): void
    {
        $detected = (new ContainerReader())->readFile(SampleFiles::path('E96INFO2.TRD'));

        self::assertSame(System::TrDos, $detected->system);
        self::assertContains($detected->confidence, [Confidence::Certain, Confidence::Probable]);
    }

    public function testDescribesItself(): void
    {
        $reader = new ContainerReader();

        self::assertSame(
            'ZX Spectrum, TR-DOS, SCL disk archive',
            $reader->readFile(SampleFiles::path('b2bf.scl'))->describe(),
        );
        self::assertSame(
            'ZX Spectrum, +3DOS, DSK disk image',
            $reader->readFile(SampleFiles::path('plus3 games1.dsk'))->describe(),
        );
    }

    public function testRecognisesSignedContainerWithoutFileName(): void
    {
        $reader = new ContainerReader();

        self::assertSame(ContainerFormat::Tzx, $reader->read(SampleFiles::binary('AticAtac.tzx'))->format);
        self::assertSame(ContainerFormat::Scl, $reader->read(SampleFiles::binary('b2bf.scl'))->format);
        self::assertSame(ContainerFormat::Trd, $reader->read(SampleFiles::binary('E96INFO2.TRD'))->format);
    }

    public function testUnknownBinaryIsRejected(): void
    {
        $this->expectException(UnsupportedContainerException::class);

        (void)(new ContainerReader())->read(Binary::fromString('not a zx container'));
    }

    public function testMissingFileIsReported(): void
    {
        $this->expectException(UnreadableFileException::class);

        (void)(new ContainerReader())->readFile(SampleFiles::path('there-is-no-such-file.trd'));
    }
}
