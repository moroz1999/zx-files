<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\OpusDos;

use ZxFiles\Binary\BinaryReader;

final readonly class CatalogueEntryReader
{
    public function read(BinaryReader $reader): ?CatalogueEntry
    {
        if ($reader->remaining() < CatalogueEntry::LENGTH) {
            return null;
        }

        return CatalogueEntry::fromRecord(
            lengthAndFlags: $reader->readWord(),
            firstBlock: $reader->readWord(),
            lastBlock: $reader->readWord(),
            name: $reader->readString(CatalogueEntry::NAME_LENGTH),
        );
    }
}
