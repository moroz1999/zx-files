<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Archive\Tar;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\Archive\Tar\TarEntryReader;
use ZxFiles\Archive\Tar\TarFile;
use ZxFiles\Archive\Tar\TarParser;
use ZxFiles\Basic\BasicProgramParser;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\Detection\Confidence;
use ZxFiles\Directory;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Platform;
use ZxFiles\System;
use ZxFiles\Tests\SampleFiles;
use ZxFiles\ZxSpectrum\Plus3Dos\Plus3DosHeader;

#[CoversClass(TarParser::class)]
#[CoversClass(TarEntryReader::class)]
final class TarParserTest extends TestCase
{
    private const string SAMPLE = 'ATRIBUTC.TAR';

    public function testParsesEsxdosArchive(): void
    {
        $archive = (new TarParser())->parse(SampleFiles::binary(self::SAMPLE));

        self::assertCount(14, $archive->files());
    }

    /**
     * The first container in the library whose directories are real: a tar stores a path per
     * entry, so the tree is built from those paths rather than being flat by definition.
     */
    public function testBuildsTheDirectoryTreeFromPaths(): void
    {
        $archive = (new TarParser())->parse(SampleFiles::binary(self::SAMPLE));

        self::assertSame([], $archive->root->files);
        self::assertCount(1, $archive->root->directories);

        $directory = $archive->root->directories[0];
        self::assertInstanceOf(Directory::class, $directory);
        self::assertSame('ATRIBUTC', $directory->name);
        self::assertSame('ATRIBUTC', $directory->path);
        self::assertCount(14, $directory->files);
        self::assertCount(14, $archive->root->allFiles());
    }

    public function testResolvesFilesByPath(): void
    {
        $archive = (new TarParser())->parse(SampleFiles::binary(self::SAMPLE));

        $file = $archive->file('ATRIBUTC/ATRIBUTC.BAS');

        self::assertInstanceOf(TarFile::class, $file);
        self::assertSame('ATRIBUTC.BAS', $file->fullName);
        self::assertSame('ATRIBUTC', $file->name);
        self::assertSame('BAS', $file->extension);
        self::assertSame('ATRIBUTC/ATRIBUTC.BAS', $file->path);
        self::assertNull($archive->file('ATRIBUTC/NOTHERE.COD'));
    }

    #[DataProvider('archiveFiles')]
    public function testFile(int $index, string $path, int $size, string $md5): void
    {
        $file = (new TarParser())->parse(SampleFiles::binary(self::SAMPLE))->files()[$index];

        self::assertSame($path, $file->path);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
        self::assertFalse($file->isTruncated());
    }

    /**
     * @return list<array{index: int, path: string, size: int, md5: string}>
     */
    public static function archiveFiles(): array
    {
        return [
            ['index' => 0, 'path' => 'ATRIBUTC/ATRIBUTC.TXT', 'size' => 704, 'md5' => '49301fb8d44e61abfc11eec29fb20d20'],
            ['index' => 2, 'path' => 'ATRIBUTC/ATRIBUTC.BAS', 'size' => 240, 'md5' => '9dbd79f4cbda9ef7aff60ee06c4aae17'],
            ['index' => 4, 'path' => 'ATRIBUTC/PART6.COD', 'size' => 40121, 'md5' => '610eff4f4052895be23a9dd158e4447d'],
            ['index' => 11, 'path' => 'ATRIBUTC/PART12.COD', 'size' => 39161, 'md5' => 'd569e34e31e86740eae82628143ad5ec'],
        ];
    }

    public function testKeepsPosixMetadata(): void
    {
        $file = (new TarParser())->parse(SampleFiles::binary(self::SAMPLE))->file('ATRIBUTC/ATRIBUTC.BAS');

        self::assertInstanceOf(TarFile::class, $file);
        self::assertSame(0o644, $file->mode);
        self::assertSame('sam', $file->userName);
        self::assertSame('sam', $file->groupName);
        self::assertGreaterThan(0, $file->modifiedAt);
    }

    /**
     * Every tar header carries a checksum over its own bytes, so a wrong entry length shows
     * up immediately as the next header failing to validate.
     */
    public function testEveryHeaderChecksumHolds(): void
    {
        $binary = SampleFiles::binary(self::SAMPLE);
        $reader = new TarEntryReader();
        $offset = 0;
        $entries = 0;

        while (($entry = $reader->read($binary, $offset)) !== null) {
            self::assertTrue($entry->isChecksumValid, $entry->path . ' has a broken header checksum');
            self::assertTrue($entry->hasUstarMagic, $entry->path . ' is not ustar');
            $offset = $entry->dataOffset + $entry->paddedSize();
            $entries++;
        }

        self::assertSame(15, $entries, 'fourteen files and one directory entry');
    }

    /**
     * esxDOS saves BASIC with the same 128 byte header +3DOS uses, so a file pulled out of
     * an archive goes straight through the +3DOS and BASIC layers.
     */
    public function testEsxdosBasicLoaderCanBeListed(): void
    {
        $file = (new TarParser())->parse(SampleFiles::binary(self::SAMPLE))->file('ATRIBUTC/ATRIBUTC.BAS');
        self::assertNotNull($file);

        $header = Plus3DosHeader::read(Binary::fromString($file->contents()));
        self::assertNotNull($header);
        self::assertTrue($header->isChecksumValid);

        $program = (new BasicProgramParser())->parse(
            substr($file->contents(), Plus3DosHeader::LENGTH, $header->dataLength),
        );

        // esxDOS loads from storage with LOAD *"name"
        self::assertStringContainsString(' LOAD *"PART"', (string)$program->line(1));
    }

    public function testDeclaresWhatItFound(): void
    {
        $parser = new TarParser();
        $detection = $parser->detect(SampleFiles::binary(self::SAMPLE));

        self::assertSame(ContainerFormat::Tar, $parser->format);
        // A tar is a way to ship a tree, not a system of its own.
        self::assertSame(Platform::Generic, $detection?->platform);
        self::assertSame(System::None, $detection?->system);
        self::assertSame(Confidence::Certain, $detection?->confidence);
    }

    public function testForeignBinaryIsRejected(): void
    {
        $parser = new TarParser();

        self::assertNull($parser->detect(SampleFiles::binary('b2bf.scl')));
        self::assertNull($parser->detect(Binary::fromString(str_repeat("\x00", 1024))));

        $this->expectException(InvalidContainerException::class);
        (void)$parser->parse(Binary::fromString('not an archive'));
    }
}
