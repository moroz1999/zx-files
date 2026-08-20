<?php

declare(strict_types=1);

namespace ZxFiles\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\DirectoryBuilder;
use ZxFiles\File;
use ZxFiles\ZxSpectrum\Tape\TapeFile;

#[CoversClass(DirectoryBuilder::class)]
final class DirectoryBuilderTest extends TestCase
{
    public function testNestsFilesByTheirPaths(): void
    {
        $root = (new DirectoryBuilder())->build([
            ['path' => 'GAMES/ELITE/LOADER.BAS', 'file' => $this->file('LOADER.BAS')],
            ['path' => 'GAMES/ELITE/CODE.BIN', 'file' => $this->file('CODE.BIN')],
            ['path' => 'GAMES/README.TXT', 'file' => $this->file('README.TXT')],
            ['path' => 'BOOT.BAS', 'file' => $this->file('BOOT.BAS')],
        ]);

        self::assertCount(1, $root->files);
        self::assertCount(1, $root->directories);
        self::assertCount(4, $root->allFiles());

        $games = $root->directory('GAMES');
        self::assertNotNull($games);
        self::assertSame('GAMES', $games->path);
        self::assertCount(1, $games->files);

        $elite = $games->directory('ELITE');
        self::assertNotNull($elite);
        self::assertSame('GAMES/ELITE', $elite->path);
        self::assertCount(2, $elite->files);
        self::assertNotNull($root->find('GAMES/ELITE/CODE.BIN'));
    }

    public function testDirectoriesWithoutFilesSurvive(): void
    {
        $root = (new DirectoryBuilder())->build([], ['EMPTY', 'DEEP/NESTED']);

        self::assertNotNull($root->directory('EMPTY'));
        self::assertSame([], $root->directory('EMPTY')?->files);
        self::assertSame('DEEP/NESTED', $root->find('DEEP/NESTED')?->path);
    }

    public function testLeadingAndRepeatedSeparatorsAreIgnored(): void
    {
        $root = (new DirectoryBuilder())->build([
            ['path' => './GAMES//ELITE.BIN', 'file' => $this->file('ELITE.BIN')],
            ['path' => 'GAMES\\ARC.BIN', 'file' => $this->file('ARC.BIN')],
        ]);

        self::assertCount(1, $root->directories);
        self::assertCount(2, $root->directory('GAMES')?->files ?? []);
    }

    private function file(string $name): File
    {
        return TapeFile::headerless($name, Binary::fromString('data')->sliceAt(0, 4));
    }
}
