<?php

declare(strict_types=1);

namespace ZxFiles\Tests\CpM;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\Binary\ByteSource;
use ZxFiles\CpM\CpMDirectoryReader;
use ZxFiles\CpM\DirectoryEntryReader;
use ZxFiles\CpM\DiskParameterBlock;

#[CoversClass(CpMDirectoryReader::class)]
#[CoversClass(DirectoryEntryReader::class)]
#[CoversClass(DiskParameterBlock::class)]
final class CpMDirectoryReaderTest extends TestCase
{
    public function testParameterBlockDerivesTheCpMConstants(): void
    {
        $parameters = $this->parameters();

        self::assertSame(4, $parameters->sectorsPerBlock);
        self::assertSame(256, $parameters->directoryEntries);
        // 159 logical tracks of data (160 minus the reserved one), 9 sectors of 512 bytes,
        // in 2 KB blocks. Only the resulting pointer width matters for reading.
        self::assertSame(357, $parameters->totalBlocks());
        self::assertTrue($parameters->usesWordBlockPointers());
        self::assertSame(8, $parameters->blockPointersPerEntry());
    }

    public function testEightBitPointersAreUsedOnSmallDisks(): void
    {
        $parameters = new DiskParameterBlock(
            tracksPerSide: 40,
            sides: 1,
            sectorsPerTrack: 9,
            sectorSize: 512,
            reservedTracks: 1,
            blockSize: 1024,
            directoryBlocks: 2,
        );

        self::assertSame(175, $parameters->totalBlocks());
        self::assertFalse($parameters->usesWordBlockPointers());
        self::assertSame(16, $parameters->blockPointersPerEntry());
        self::assertSame(0, $parameters->extentMask());
    }

    public function testReadsNameAttributesAndBlocks(): void
    {
        $directory = Binary::fromString($this->entry(
            user: 0,
            name: 'GAME    ',
            extension: "BA\xD3", // high bit on the S marks the file as archived
            extent: 0,
            records: 4,
            blocks: [10, 11],
        ));

        $files = (new CpMDirectoryReader())->read($directory, $this->parameters(), $this->blocks());

        self::assertCount(1, $files);
        self::assertSame('GAME.BAS', $files[0]->fullName());
        self::assertSame(512, $files[0]->size);
        self::assertTrue($files[0]->isArchived);
        self::assertFalse($files[0]->isReadOnly);
    }

    public function testFreeAndLabelEntriesAreNotFiles(): void
    {
        $directory = Binary::fromString(
            $this->entry(user: 0xE5, name: '        ', extension: '   ', extent: 0, records: 0, blocks: [])
            . $this->entry(user: 0x20, name: 'LABEL   ', extension: '   ', extent: 0, records: 0, blocks: [1])
            . $this->entry(user: 3, name: 'REAL    ', extension: 'BIN', extent: 0, records: 1, blocks: [2]),
        );

        $files = (new CpMDirectoryReader())->read($directory, $this->parameters(), $this->blocks());

        self::assertCount(1, $files);
        self::assertSame('REAL.BIN', $files[0]->fullName());
        self::assertSame(3, $files[0]->user);
    }

    /**
     * A file longer than one entry can address continues in further entries, numbered by
     * extent. The size is what the highest extent reaches, not the sum of record counts.
     */
    public function testExtentsOfOneFileAreJoined(): void
    {
        $directory = Binary::fromString(
            $this->entry(user: 0, name: 'BIG     ', extension: 'BIN', extent: 0, records: 128, blocks: [10, 11, 12, 13, 14, 15, 16, 17])
            . $this->entry(user: 0, name: 'BIG     ', extension: 'BIN', extent: 2, records: 32, blocks: [18]),
        );

        $files = (new CpMDirectoryReader())->read($directory, $this->parameters(), $this->blocks());

        self::assertCount(1, $files);
        // Two full 16 KB extents, then 32 records of the third.
        self::assertSame(2 * 16384 + 32 * 128, $files[0]->size);
    }

    private function parameters(): DiskParameterBlock
    {
        return new DiskParameterBlock(
            tracksPerSide: 80,
            sides: 2,
            sectorsPerTrack: 9,
            sectorSize: 512,
            reservedTracks: 1,
            blockSize: 2048,
            directoryBlocks: 4,
        );
    }

    /**
     * @return callable(int): ByteSource
     */
    private function blocks(): callable
    {
        return static fn(int $block): ByteSource
            => Binary::fromString(str_repeat(chr($block & 0xFF), 2048))->sliceAt(0, 2048);
    }

    /**
     * @param list<int> $blocks
     */
    private function entry(
        int $user,
        string $name,
        string $extension,
        int $extent,
        int $records,
        array $blocks,
    ): string {
        $entry = chr($user) . $name . $extension
            . chr($extent % 32) . "\x00" . chr(intdiv($extent, 32)) . chr($records);

        // This disk uses sixteen bit allocation pointers.
        $allocation = '';
        for ($pointer = 0; $pointer < 8; $pointer++) {
            $allocation .= pack('v', $blocks[$pointer] ?? 0);
        }

        return $entry . $allocation;
    }
}
