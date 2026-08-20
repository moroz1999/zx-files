<?php

declare(strict_types=1);

namespace ZxFiles\Basic;

use ZxFiles\Binary\Binary;
use ZxFiles\Binary\BinaryReader;
use ZxFiles\Binary\BinarySlice;

/**
 * Decodes the tokenized ZX Spectrum BASIC program area into readable lines.
 *
 * Program area layout, repeated per line:
 *   2 bytes  line number, big-endian
 *   2 bytes  line length, little-endian
 *   n bytes  tokenized text, terminated by ENTER
 */
final readonly class BasicProgramParser
{
    /** Line numbers at or above this value belong to the variables area, not to the program. */
    public const int VARIABLES_AREA_LINE_NUMBER = 32938;
    private const int ENTER = 0x0D;
    private const int NUMBER_MARKER = 0x0E;
    private const int NUMBER_LENGTH = 5;

    public function __construct(private BasicTokenTable $tokens = new BasicTokenTable())
    {
    }

    public function parse(Binary|BinarySlice|string $source): BasicProgram
    {
        $binary = match (true) {
            $source instanceof Binary => $source,
            $source instanceof BinarySlice => Binary::fromString($source->bytes()),
            default => Binary::fromString($source),
        };

        $reader = $binary->reader();
        $lines = [];
        while ($reader->hasMore()) {
            $lineNumber = $reader->readWordBigEndian();
            if ($lineNumber >= self::VARIABLES_AREA_LINE_NUMBER) {
                break;
            }

            $lines[] = new BasicLine($lineNumber, $this->readLineText($reader));
        }

        return new BasicProgram($lines);
    }

    private function readLineText(BinaryReader $reader): string
    {
        $remaining = $reader->readWord();
        $text = '';
        while ($remaining > 0 && $reader->hasMore()) {
            $code = $reader->readByte();
            $remaining--;

            if ($code === self::ENTER) {
                continue;
            }
            if ($code === self::NUMBER_MARKER) {
                // The ASCII digits already precede the marker, so the binary value is skipped.
                $reader->skip(self::NUMBER_LENGTH);
                $remaining -= self::NUMBER_LENGTH;
                continue;
            }

            $text .= $this->tokens->token($code);
        }

        return $text;
    }
}
