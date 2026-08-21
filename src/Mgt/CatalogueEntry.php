<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use ZxFiles\Binary\Binary;

/**
 * One 256 byte catalogue record.
 *
 *   0x00  1    status: type in bits 0-4, protected in bit 6, hidden in bit 7
 *   0x01  10   name, space padded — all ten bytes
 *   0x0B  2    number of sectors, big-endian
 *   0x0D  2    first sector: track byte with the side in bit 7, then the sector number
 *   0x0F  195  allocation map
 *   0xD2  46   type-specific metadata
 *
 * The sector count is the one big-endian word in a structure whose other words are
 * little-endian.
 *
 * Everything up to the metadata is the same on every disk of the family. What the type
 * number means, and what the metadata holds, belongs to the system that wrote the disk —
 * an MgtDialect reads it.
 */
final readonly class CatalogueEntry
{
    public const int LENGTH = 256;
    public const int NAME_LENGTH = 10;
    public const int METADATA_LENGTH = 46;
    public const int TYPE_MASK = 0x1F;
    public const int PROTECTED_FLAG = 0x40;
    public const int HIDDEN_FLAG = 0x80;

    public int $rawType;
    public bool $isProtected;
    public bool $isHidden;

    public function __construct(
        public int $status,
        /** All ten bytes as recorded, padding included. */
        public string $name,
        public int $sectorCount,
        public SectorAddress $firstSector,
        public AllocationBitmap $bitmap,
        /** Bytes 210 to 255 of the record; what they mean is up to the type. */
        public Binary $metadata,
    ) {
        $this->rawType = $status & self::TYPE_MASK;
        $this->isProtected = ($status & self::PROTECTED_FLAG) !== 0;
        $this->isHidden = ($status & self::HIDDEN_FLAG) !== 0;
    }

    /** A slot that was never used: type zero and a name that begins with a zero byte. */
    public function isUnused(): bool
    {
        return $this->rawType === 0 && ($this->name === '' || $this->name[0] === "\x00");
    }

    /** Type zero on a named record is a file that was erased; the slot keeps its contents. */
    public function isErased(): bool
    {
        return $this->rawType === 0;
    }

    /** Sectors the file's own map claims, which is the allocation the disk really holds. */
    public function allocatedSectors(): int
    {
        return $this->bitmap->count();
    }
}
