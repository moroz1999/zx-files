<?php

declare(strict_types=1);

namespace ZxFiles\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\ZxSpectrum\Tape\TapeFile;

#[CoversClass(Directory::class)]
final class DirectoryTest extends TestCase
{
    public function testFlatSystemsExposeEverythingInTheRoot(): void
    {
        $root = new Directory(name: '', files: [$this->file('BOOT'), $this->file('DATA')]);

        self::assertSame([], $root->directories);
        self::assertCount(2, $root->files);
        self::assertCount(2, $root->allFiles());
        self::assertSame('BOOT', $root->file('BOOT')?->fullName);
        self::assertNull($root->file('MISSING'));
    }

    public function testNestedDirectoriesResolveByPath(): void
    {
        $nested = new Directory(name: 'GAMES', files: [$this->file('ELITE')], path: 'DISK/GAMES');
        $branch = new Directory(name: 'DISK', files: [$this->file('README')], directories: [$nested], path: 'DISK');
        $root = new Directory(name: '', directories: [$branch]);

        self::assertSame($branch, $root->find('DISK'));
        self::assertSame($nested, $root->find('DISK/GAMES'));
        self::assertSame('ELITE', $root->find('DISK/GAMES/ELITE')?->fullName);
        self::assertNull($root->find('DISK/NOPE/ELITE'));
        self::assertSame('DISK/GAMES', $nested->path);
    }

    public function testAllFilesWalksTheWholeTree(): void
    {
        $root = new Directory(
            name: '',
            files: [$this->file('ROOT')],
            directories: [
                new Directory(name: 'A', files: [$this->file('A1'), $this->file('A2')]),
                new Directory(name: 'B', directories: [new Directory(name: 'C', files: [$this->file('C1')])]),
            ],
        );

        $names = array_map(static fn(File $file): string => $file->fullName, $root->allFiles());

        self::assertSame(['ROOT', 'A1', 'A2', 'C1'], $names);
    }

    private function file(string $name): File
    {
        return TapeFile::headerless($name, Binary::fromString('payload')->sliceAt(0, 7));
    }
}
