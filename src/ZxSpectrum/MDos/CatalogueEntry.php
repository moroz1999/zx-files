<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

/**
 * One 32 byte catalogue record.
 *
 *   0      1   file type, a single letter MDOS shows as an extension
 *   1-10   10  name, padded with zeroes
 *   11-12  2   length of the file
 *   13-14  2   start address, or the auto-start line of a BASIC program
 *   15-16  2   length of a BASIC program without its variables; nothing for the other types
 *   17-18  2   first sector of the file, as an entry into the FAT
 *   19     1   always zero
 *   20     1   attributes
 *   21     1   third byte of the length, for a file longer than 65535 bytes
 *   22-31  10  filled with 229
 *
 * An erased record is not marked, it is overwritten: the whole of it becomes 229.
 */
final readonly class CatalogueEntry
{
    public const int LENGTH = 32;
    public const int NAME_LENGTH = 10;
    /** The byte an unused record begins with; a disk formatted by a tool may use zero. */
    public const int ERASED = 0xE5;

    public ?MDosFileType $type;
    public string $extension;
    public MDosAttributes $attributes;

    public function __construct(
        public int $rawType,
        /** All ten bytes as recorded, padding included. */
        public string $name,
        public int $length,
        public int $firstParameter,
        public int $secondParameter,
        public int $firstSector,
        public int $reserved,
        int $attributeBits,
    ) {
        $this->type = MDosFileType::tryFrom(chr($rawType));
        $this->extension = $rawType >= 0x20 && $rawType < 0x7F ? rtrim(chr($rawType)) : '';
        $this->attributes = new MDosAttributes($attributeBits);
    }

    public function isUsed(): bool
    {
        return $this->rawType !== self::ERASED && $this->rawType !== 0;
    }

    /**
     * A name of printable characters, and the one byte the format says is always zero. The
     * type is not checked: MDOS shows whatever letter is there, and a file manager that
     * builds folders on top of the catalogue writes a space.
     */
    public function isPlausible(): bool
    {
        if ($this->reserved !== 0) {
            return false;
        }

        foreach (str_split($this->name) as $character) {
            $code = ord($character);
            if ($code !== 0 && $code < 0x20) {
                return false;
            }
        }

        return true;
    }
}
