<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Binary;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\Binary\BinaryReader;

#[CoversClass(BinaryReader::class)]
#[CoversClass(Binary::class)]
final class BinaryReaderTest extends TestCase
{
    public function testReadsIntegersInBothByteOrders(): void
    {
        $reader = Binary::fromString("\x01\x02\x03\x04\x05\x06\x07\x08\x09\x0A")->reader();

        self::assertSame(0x01, $reader->readByte());
        self::assertSame(0x0302, $reader->readWord());
        self::assertSame(0x060504, $reader->readTriplet());
        self::assertSame(0x0A090807, $reader->readDWord());
    }

    public function testReadsBigEndianWordForBasicLineNumbers(): void
    {
        $reader = Binary::fromString("\x00\x0A")->reader();

        self::assertSame(10, $reader->readWordBigEndian());
    }

    public function testReadingPastTheEndYieldsZeroAndStillAdvances(): void
    {
        $reader = Binary::fromString("\x01")->reader();
        $reader->readByte();

        self::assertFalse($reader->hasMore());
        self::assertSame(0, $reader->readByte());
        self::assertSame(0, $reader->readWord());
        self::assertSame(4, $reader->offset());
    }

    public function testSeekNeverMovesBeforeTheStart(): void
    {
        $reader = Binary::fromString('abc')->reader();
        $reader->skip(-100);

        self::assertSame(0, $reader->offset());
        self::assertSame('abc', $reader->readString(10));
    }

    public function testSliceIsResolvedLazilyFromTheSource(): void
    {
        $binary = Binary::fromString('HELLOWORLD');
        $slice = $binary->sliceAt(5, 5);

        self::assertSame('WORLD', $slice->bytes());
        self::assertFalse($slice->isTruncated());
        self::assertTrue($binary->sliceAt(8, 5)->isTruncated());
    }
}
