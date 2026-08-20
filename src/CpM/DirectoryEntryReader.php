<?php

declare(strict_types=1);

namespace ZxFiles\CpM;

use ZxFiles\Binary\BinaryReader;

/**
 * Decodes 32 byte directory entries. The high bit of each name and extension character
 * carries a file attribute, so names have to be masked back to seven bit ASCII.
 */
final readonly class DirectoryEntryReader
{
    private const int NAME_LENGTH = 8;
    private const int EXTENSION_LENGTH = 3;
    private const int ATTRIBUTE_BIT = 0x80;

    public function read(BinaryReader $reader, DiskParameterBlock $parameters): ?DirectoryEntry
    {
        if ($reader->remaining() < DirectoryEntry::LENGTH) {
            return null;
        }

        $status = $reader->readByte();
        $rawName = $reader->readString(self::NAME_LENGTH);
        $rawExtension = $reader->readString(self::EXTENSION_LENGTH);
        $extentLow = $reader->readByte();
        $lastRecordBytes = $reader->readByte();
        $extentHigh = $reader->readByte();
        $recordCount = $reader->readByte();

        $blocks = [];
        for ($pointer = 0; $pointer < $parameters->blockPointersPerEntry(); $pointer++) {
            $block = $parameters->usesWordBlockPointers() ? $reader->readWord() : $reader->readByte();
            if ($block !== 0) {
                $blocks[] = $block;
            }
        }

        return new DirectoryEntry(
            status: $status,
            name: rtrim($this->maskAttributes($rawName)),
            extension: rtrim($this->maskAttributes($rawExtension)),
            extent: $extentLow + $extentHigh * 32,
            recordCount: $recordCount,
            lastRecordBytes: $lastRecordBytes,
            blocks: $blocks,
            isReadOnly: (ord($rawExtension[0] ?? "\0") & self::ATTRIBUTE_BIT) !== 0,
            isSystem: (ord($rawExtension[1] ?? "\0") & self::ATTRIBUTE_BIT) !== 0,
            isArchived: (ord($rawExtension[2] ?? "\0") & self::ATTRIBUTE_BIT) !== 0,
        );
    }

    private function maskAttributes(string $value): string
    {
        $masked = '';
        foreach (str_split($value) as $character) {
            $masked .= chr(ord($character) & 0x7F);
        }

        return $masked;
    }
}
