<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use ZxFiles\Binary\BinaryReader;

final readonly class CatalogueEntryReader
{
    private const int NAME_LENGTH = 8;
    private const int TYPE_LENGTH = 3;

    public function read(BinaryReader $reader): ?CatalogueEntry
    {
        if ($reader->remaining() < CatalogueEntry::LENGTH) {
            return null;
        }

        $start = $reader->offset();
        $name = $this->text($reader->readString(self::NAME_LENGTH));
        $type = $this->text($reader->readString(self::TYPE_LENGTH));
        $status = new FileStatus($reader->readByte());
        $loadAddress = $reader->readWord();
        $length = $reader->readTriplet();
        $block = $reader->readWord();

        $reader->seek($start + 26);
        $checksum = $reader->readWord();
        $time = $reader->readWord();
        $date = $reader->readWord();
        $reader->seek($start + CatalogueEntry::LENGTH);

        return new CatalogueEntry(
            name: $name,
            type: $type,
            status: $status,
            loadAddress: $loadAddress,
            length: $length,
            block: $block,
            checksum: $checksum,
            time: $time,
            date: $date,
        );
    }

    /** Names may hold characters of the Russian character set, so only padding is stripped. */
    private function text(string $value): string
    {
        return rtrim($value, " \x00");
    }
}
