<?php

declare(strict_types=1);

namespace ZxFiles\Text;

use ZxFiles\Basic\BasicTokenTable;

/**
 * Turns bytes recorded on a ZX Spectrum disk into UTF-8.
 *
 * Nothing in the library decodes text on its own: names and file contents are kept exactly
 * as they were stored, because only the caller knows which character set a given disk used.
 */
final readonly class TextDecoder
{
    public function __construct(private BasicTokenTable $sinclair = new BasicTokenTable())
    {
    }

    public function toUtf8(string $bytes, Charset $charset = Charset::Cp866): string
    {
        $text = '';
        foreach (str_split($bytes) as $character) {
            $text .= $this->character(ord($character), $charset);
        }

        return $text;
    }

    /**
     * The same conversion for whole text files: carriage returns, which is how these systems
     * end a line, become newlines.
     */
    public function toText(string $bytes, Charset $charset = Charset::Cp866): string
    {
        // Line breaks are split off before conversion, because a character set of its own
        // has no reason to carry them: the ZX Spectrum table maps them to nothing at all.
        $lines = preg_split("/\r\n|\r|\n/", $bytes) ?: [];

        return implode("\n", array_map(fn(string $line): string => $this->toUtf8($line, $charset), $lines));
    }

    private function character(int $byte, Charset $charset): string
    {
        if ($charset === Charset::Sinclair) {
            return $this->sinclair->token($byte);
        }
        if ($byte === 0x0D || $byte === 0x0A || $byte === 0x09) {
            return chr($byte);
        }
        if ($byte < 0x20) {
            return '';
        }
        if ($byte < 0x80) {
            return chr($byte);
        }

        return Cp866Table::CHARACTERS[$byte] ?? '';
    }
}
