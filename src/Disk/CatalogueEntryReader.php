<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

use ZxFiles\Binary\BinaryReader;
use ZxFiles\Disk\Info\BasicProgramInfo;
use ZxFiles\Disk\Info\CodeInfo;
use ZxFiles\Disk\Info\DataArrayInfo;
use ZxFiles\Disk\Info\DiskFileInfo;
use ZxFiles\Disk\Info\PrintInfo;

/**
 * Decodes a catalogue entry. TRD entries carry a trailing track/sector pair, SCL entries
 * do not — everything before that is identical, so both containers share this reader.
 */
final readonly class CatalogueEntryReader
{
    public const int TRD_ENTRY_LENGTH = 16;
    public const int SCL_ENTRY_LENGTH = 14;

    private const int DELETED_MARKER = 0x01;
    private const int NAME_LENGTH = 8;
    private const int FIRST_PARAMETER_OFFSET = 9;

    public function __construct(private DiskGeometry $geometry = new DiskGeometry())
    {
    }

    public function read(BinaryReader $reader, int $entryLength): ?CatalogueEntry
    {
        $entryStart = $reader->offset();
        if ($reader->remaining() < $entryLength) {
            return null;
        }

        $isDeleted = $reader->peekByte() === self::DELETED_MARKER;
        $name = $this->printableOnly(trim($reader->readString(self::NAME_LENGTH)));
        $extension = $this->printableOnly($reader->readString(1));

        $reader->seek($entryStart + self::FIRST_PARAMETER_OFFSET);
        $firstParameter = $reader->readWord();
        $secondParameter = $reader->readWord();
        $sectorsLength = $reader->readByte();

        $placement = $entryLength === self::TRD_ENTRY_LENGTH
            ? new DiskPlacement(track: $reader->peekByte(1), sector: $reader->peekByte())
            : null;

        $reader->seek($entryStart + $entryLength);

        $type = DiskFileType::tryFrom($extension);
        $info = $this->readInfo($type, $firstParameter, $secondParameter);

        return new CatalogueEntry(
            name: $name,
            extension: $extension,
            type: $type,
            info: $info,
            sectorsLength: $sectorsLength,
            dataLength: $this->resolveDataLength($info, $sectorsLength),
            isDeleted: $isDeleted,
            placement: $placement,
        );
    }

    private function readInfo(?DiskFileType $type, int $firstParameter, int $secondParameter): DiskFileInfo
    {
        return match ($type) {
            DiskFileType::BasicProgram => new BasicProgramInfo(
                programWithVariablesLength: $firstParameter,
                programLength: $secondParameter,
            ),
            DiskFileType::DataArray => new DataArrayInfo($secondParameter),
            DiskFileType::Print => new PrintInfo(number: $firstParameter & 0xFF, length: $secondParameter),
            // Code, and any unrecognised extension, stores a start address and a length.
            default => new CodeInfo(startAddress: $firstParameter, length: $secondParameter),
        };
    }

    /**
     * A declared length is trusted only when it agrees with the allocated sectors; otherwise the
     * whole allocation is returned, so a damaged header cannot truncate real data.
     */
    private function resolveDataLength(DiskFileInfo $info, int $sectorsLength): int
    {
        $declaredLength = $info->declaredLength();
        if (!$info instanceof BasicProgramInfo && !$info instanceof CodeInfo) {
            return $declaredLength;
        }

        return $this->geometry->sectorsFor($declaredLength) === $sectorsLength
            ? $declaredLength
            : $sectorsLength * DiskGeometry::SECTOR_LENGTH;
    }

    private function printableOnly(string $value): string
    {
        return (string)preg_replace('/[[:^print:]]/', '', $value);
    }
}
