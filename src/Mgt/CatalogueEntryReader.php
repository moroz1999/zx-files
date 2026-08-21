<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use ZxFiles\Binary\Binary;

/**
 * Decodes one catalogue record. Two of them share a 512 byte sector, so the record is read
 * at an offset rather than from a binary of its own.
 */
final readonly class CatalogueEntryReader
{
    public function read(Binary $binary, int $offset = 0): CatalogueEntry
    {
        $reader = $binary->reader($offset);

        return new CatalogueEntry(
            status: $reader->readByte(),
            name: $reader->readString(CatalogueEntry::NAME_LENGTH),
            sectorCount: $reader->readWordBigEndian(),
            firstSector: SectorAddress::fromBytes($reader->readByte(), $reader->readByte()),
            bitmap: new AllocationBitmap($reader->readString(AllocationBitmap::LENGTH)),
            metadata: Binary::fromString($reader->readString(CatalogueEntry::METADATA_LENGTH)),
        );
    }
}
