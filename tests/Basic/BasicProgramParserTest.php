<?php

declare(strict_types=1);

namespace ZxFiles\Tests\Basic;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Basic\BasicProgramParser;
use ZxFiles\Binary\Binary;
use ZxFiles\ZxSpectrum\TrDos\SclParser;
use ZxFiles\ZxSpectrum\Tape\TapParser;
use ZxFiles\Tests\SampleFiles;

#[CoversClass(BasicProgramParser::class)]
final class BasicProgramParserTest extends TestCase
{
    public function testDecodesKeywordsAndSkipsEmbeddedNumbers(): void
    {
        // 10 PRINT 10 — the digits are followed by the 0x0E marker and the binary value.
        $line = "\xF5\x31\x30\x0E\x00\x00\x0A\x00\x00\x0D";
        $binary = "\x00\x0A" . pack('v', strlen($line)) . $line;

        $program = (new BasicProgramParser())->parse($binary);

        self::assertCount(1, $program->lines);
        self::assertSame(10, $program->lines[0]->number);
        self::assertSame(' PRINT 10', $program->lines[0]->text);
    }

    public function testStopsAtTheVariablesArea(): void
    {
        $binary = "\x00\x0A\x02\x00\xF5\x0D" . pack('n', BasicProgramParser::VARIABLES_AREA_LINE_NUMBER) . 'rubbish';

        $program = (new BasicProgramParser())->parse($binary);

        self::assertCount(1, $program->lines);
        self::assertSame(' PRINT ', $program->firstLine()?->text);
    }

    public function testEmptyBinaryProducesEmptyProgram(): void
    {
        $program = (new BasicProgramParser())->parse('');

        self::assertTrue($program->isEmpty());
        self::assertNull($program->firstLine());
        self::assertSame('', $program->toText());
    }

    public function testDecodesBasicLoaderFromTape(): void
    {
        $tape = (new TapParser())->parse(SampleFiles::binary('AIRWOLF1.TAP'));
        $loader = $tape->file('Airwolf.B');
        self::assertNotNull($loader);

        $program = (new BasicProgramParser())->parse($loader->contents());

        self::assertSame(10, $program->firstLine()?->number);
        self::assertSame(' BORDER 0: CLEAR 23999: POKE 23659,0', $program->firstLine()?->text);
    }

    public function testDecodesBasicLoaderFromDisk(): void
    {
        $disk = (new SclParser())->parse(SampleFiles::binary('b2bf.scl'));
        $boot = $disk->file('boot.B');
        self::assertNotNull($boot);

        $program = (new BasicProgramParser())->parse(Binary::fromString($boot->contents()));

        self::assertNotNull($program->line(10));
        self::assertStringStartsWith(' BEEP ', $program->line(10)->text);
    }

    public function testRendersTextAndHtml(): void
    {
        $binary = "\x00\x0A\x02\x00\xF5\x0D";

        $program = (new BasicProgramParser())->parse($binary);

        self::assertSame("  10 PRINT \n", $program->toText());
        self::assertSame('&nbsp;&nbsp;10 PRINT ', $program->toHtml());
    }
}
