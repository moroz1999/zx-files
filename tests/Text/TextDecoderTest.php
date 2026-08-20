<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Text;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Text\Charset;
use ZxFiles\Text\Cp866Table;
use ZxFiles\Text\TextDecoder;

#[CoversClass(TextDecoder::class)]
#[CoversClass(Cp866Table::class)]
final class TextDecoderTest extends TestCase
{
    public function testDecodesCyrillic(): void
    {
        $decoder = new TextDecoder();

        self::assertSame('Создание', $decoder->toUtf8("\x91\xAE\xA7\xA4\xA0\xAD\xA8\xA5"));
        self::assertSame('диска', $decoder->toUtf8("\xA4\xA8\xE1\xAA\xA0"));
        self::assertSame('для', $decoder->toUtf8("\xA4\xAB\xEF"));
        self::assertSame('РЕКЛАМА', $decoder->toUtf8("\x90\x85\x8A\x8B\x80\x8C\x80"));
    }

    /**
     * The text mode interfaces of these systems are drawn with box characters, and CP866
     * carries them in the same range as the letters.
     */
    public function testDecodesBoxDrawing(): void
    {
        self::assertSame('┌───┐', (new TextDecoder())->toUtf8("\xDA\xC4\xC4\xC4\xBF"));
        self::assertSame('└───┘', (new TextDecoder())->toUtf8("\xC0\xC4\xC4\xC4\xD9"));
    }

    public function testAsciiPassesThroughAndControlCodesAreDropped(): void
    {
        $decoder = new TextDecoder();

        self::assertSame('S:RES\set /-e', $decoder->toUtf8('S:RES\set /-e'));
        self::assertSame('AB', $decoder->toUtf8("A\x00\x07B"));
        self::assertSame("A\tB", $decoder->toUtf8("A\tB"));
    }

    public function testCarriageReturnsBecomeNewlines(): void
    {
        $decoder = new TextDecoder();

        self::assertSame("cls\nask", $decoder->toText("cls\rask"));
        self::assertSame("cls\nask", $decoder->toText("cls\r\nask"));
        self::assertSame("\xD0\x9E\xD0\xBA\n2", $decoder->toText("\x8E\xAA\r2"));
    }

    /**
     * The Spectrum's own character set is a different thing entirely: block graphics where
     * CP866 has letters, and whole BASIC keywords in one byte.
     */
    public function testSinclairCharsetUsesTheRomTable(): void
    {
        $decoder = new TextDecoder();

        self::assertSame(' PRINT ', $decoder->toUtf8("\xF5", Charset::Sinclair));
        self::assertSame('█', $decoder->toUtf8("\x8F", Charset::Sinclair));
        self::assertSame('£', $decoder->toUtf8("\x60", Charset::Sinclair));
        self::assertSame('AB', $decoder->toUtf8('AB', Charset::Sinclair));
        self::assertSame("10 PRINT \n20", $decoder->toText("10\xF5\r20", Charset::Sinclair));
    }

    public function testCharsetsAreNamed(): void
    {
        self::assertSame('CP866', Charset::Cp866->label());
        self::assertSame('ZX Spectrum', Charset::Sinclair->label());
        self::assertCount(128, Cp866Table::CHARACTERS);
    }
}
