<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\Tape;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\ZxSpectrum\Tape\TapeBlockLayout;
use ZxFiles\ZxSpectrum\Tape\TapeBlockReader;
use ZxFiles\ZxSpectrum\Tape\TapeBlockType;

#[CoversClass(TapeBlockReader::class)]
final class TapeBlockReaderTest extends TestCase
{
    public function testReadsStandardRomBlock(): void
    {
        // length 5: flag, three data bytes, checksum
        $reader = Binary::fromString("\x05\x00\xFF\x01\x02\x03\xAA")->reader();

        $block = (new TapeBlockReader())->read($reader);

        self::assertNotNull($block);
        self::assertSame(TapeBlockType::Data, $block->type);
        self::assertSame(3, $block->dataLength);
        self::assertSame(3, $block->dataOffset);
        self::assertSame(0xAA, $block->checksum);
        self::assertFalse($reader->hasMore());
    }

    public function testHeaderFlagOnAWrongSizedPayloadIsTreatedAsData(): void
    {
        $reader = Binary::fromString("\x05\x00\x00\x01\x02\x03\xAA")->reader();

        $block = (new TapeBlockReader())->read($reader);

        self::assertSame(TapeBlockType::Data, $block?->type);
    }

    public function testBrokenLengthOfTwoIsRepaired(): void
    {
        $reader = Binary::fromString("\x02\x00\xFF\x01\x02\xAA")->reader();

        $block = (new TapeBlockReader())->read($reader);

        self::assertSame(4, $block?->size);
        self::assertSame(2, $block?->dataLength);
    }

    public function testZeroPaddingIsConsumedSoParsingAlwaysProgresses(): void
    {
        $reader = Binary::fromString("\x00\x00\x00\x00\x00\x00\x05\x00")->reader();

        $block = (new TapeBlockReader())->read($reader);

        self::assertNotNull($block);
        self::assertSame(4, $block->dataLength);
        self::assertSame(6, $reader->offset());
        self::assertTrue($reader->hasMore());
    }

    public function testTruncatedBlockStillTerminates(): void
    {
        $reader = Binary::fromString("\xFF\xFF\xFF")->reader();
        $blockReader = new TapeBlockReader();

        self::assertNotNull($blockReader->read($reader));
        self::assertNull($blockReader->read($reader));
    }

    public function testTurboBlockUsesThreeByteLength(): void
    {
        $reader = Binary::fromString("\x05\x00\x00\xFF\x01\x02\x03\xAA")->reader();

        $block = (new TapeBlockReader())->read($reader, TapeBlockLayout::Turbo);

        self::assertSame(3, $block?->dataLength);
        self::assertSame(4, $block?->dataOffset);
        self::assertFalse($reader->hasMore());
    }

    public function testPureDataBlockKeepsEveryByteOfItsPayload(): void
    {
        $reader = Binary::fromString("\x04\x00\x00\x01\x02\x03\x04")->reader();

        $block = (new TapeBlockReader())->read($reader, TapeBlockLayout::PureData);

        self::assertSame(4, $block?->dataLength);
        self::assertSame(3, $block?->dataOffset);
        self::assertNull($block?->checksum);
    }
}
