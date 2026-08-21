<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use ZxFiles\Binary\Binary;

/**
 * Decodes one catalogue record. Sixteen of them share a 512 byte sector, so the record is
 * read at an offset rather than from a binary of its own.
 */
final readonly class CatalogueEntryReader
{
    private const int HIGH_LENGTH_OFFSET = 21;
    private const int HIGH_LENGTH_SHIFT = 16;

    public function read(Binary $binary, int $offset = 0): CatalogueEntry
    {
        $reader = $binary->reader($offset);
        $rawType = $reader->readByte();
        $name = $reader->readString(CatalogueEntry::NAME_LENGTH);
        $length = $reader->readWord();
        $firstParameter = $reader->readWord();
        $secondParameter = $reader->readWord();
        $firstSector = $reader->readWord();
        $reserved = $reader->readByte();
        $attributeBits = $reader->readByte();

        return new CatalogueEntry(
            rawType: $rawType,
            name: $name,
            // A file past 65535 bytes, which only a sequence ever is, counts in three bytes.
            length: $length + ($binary->byteAt($offset + self::HIGH_LENGTH_OFFSET) << self::HIGH_LENGTH_SHIFT),
            firstParameter: $firstParameter,
            secondParameter: $secondParameter,
            firstSector: $firstSector,
            reserved: $reserved,
            attributeBits: $attributeBits,
        );
    }
}
