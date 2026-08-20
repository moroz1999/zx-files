<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

use ZxFiles\ZxSpectrum\SpectrumFileType;
use ZxFiles\Binary\Binary;

/**
 * Decodes the 17 byte ROM header block.
 *
 *   1 byte   file type
 *   10 bytes name, space padded
 *   2 bytes  length of the data block that follows
 *   2 bytes  auto start line (program) or start address (code)
 *   2 bytes  start of the variable area (program)
 */
final readonly class TapeHeaderReader
{
    public const int HEADER_LENGTH = 17;
    private const int NAME_LENGTH = 10;

    public function read(Binary $binary, int $offset): ?TapeHeader
    {
        if ($offset + self::HEADER_LENGTH > $binary->length) {
            return null;
        }

        $reader = $binary->reader($offset);
        $type = SpectrumFileType::tryFrom($reader->readByte());
        $name = trim($reader->readString(self::NAME_LENGTH));
        $dataLength = $reader->readWord();
        $firstParameter = $reader->readWord();
        $secondParameter = $reader->readWord();

        return new TapeHeader(
            type: $type,
            name: $name,
            dataLength: $dataLength,
            autoStartLine: $type === SpectrumFileType::Program ? $firstParameter : null,
            variableAreaStart: $type === SpectrumFileType::Program ? $secondParameter : null,
            startAddress: $type === SpectrumFileType::Code ? $firstParameter : null,
        );
    }
}
