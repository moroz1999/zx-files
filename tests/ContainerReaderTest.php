<?php

declare(strict_types=1);

namespace ZxFiles\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerReader;
use ZxFiles\Disk\Disk;
use ZxFiles\Exception\UnreadableFileException;
use ZxFiles\Exception\UnsupportedContainerException;
use ZxFiles\Tape\Tape;

#[CoversClass(ContainerReader::class)]
final class ContainerReaderTest extends TestCase
{
    #[DataProvider('containers')]
    public function testRecognisesContainerByExtension(string $sample, string $expectedType, int $expectedFiles): void
    {
        $container = (new ContainerReader())->readFile(SampleFiles::path($sample));

        self::assertInstanceOf($expectedType, $container);
        self::assertCount($expectedFiles, $container->files);
    }

    /**
     * @return list<array{sample: string, expectedType: class-string, expectedFiles: int}>
     */
    public static function containers(): array
    {
        return [
            ['sample' => 'size_matters_by_insiders.trd', 'expectedType' => Disk::class, 'expectedFiles' => 8],
            ['sample' => 'b2bf.scl', 'expectedType' => Disk::class, 'expectedFiles' => 3],
            ['sample' => 'AIRWOLF1.TAP', 'expectedType' => Tape::class, 'expectedFiles' => 5],
            ['sample' => 'Kokotoni Wilf.tzx', 'expectedType' => Tape::class, 'expectedFiles' => 5],
        ];
    }

    public function testRecognisesSignedContainerWithoutFileName(): void
    {
        $reader = new ContainerReader();

        self::assertInstanceOf(Tape::class, $reader->read(SampleFiles::binary('AticAtac.tzx')));
        self::assertInstanceOf(Disk::class, $reader->read(SampleFiles::binary('b2bf.scl')));
        self::assertInstanceOf(Disk::class, $reader->read(SampleFiles::binary('E96INFO2.TRD')));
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
