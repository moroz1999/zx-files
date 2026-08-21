<?php

declare(strict_types=1);

namespace ZxFiles\SamCoupe\SamDos;

use ZxFiles\Binary\Binary;
use ZxFiles\Mgt\MgtFileInfo;

/**
 * What a SAMDOS record says about its file. SAM memory is paged in 16K, so a length is a
 * page count and a remainder rather than a word:
 *
 *   length = pages * 16384 + modulo
 *
 * The record keeps it at bytes 236 to 244, and the file repeats all of it in a nine byte
 * header of its own — the same fields in another order. The record is read here, since it
 * costs no sector of its own.
 *
 *   236  1  start page
 *   237  2  start address within the page
 *   239  1  pages in the length
 *   240  2  length modulo 16384
 *   242  3  execute address: page, then offset; FF FF FF when there is none
 */
final readonly class SamFileInfo implements MgtFileInfo
{
    public const int HEADER_LENGTH = 9;
    /** SAM memory is paged in 16K blocks, and a length counts whole pages and a remainder. */
    public const int PAGE_LENGTH = 16384;

    private const int START_PAGE_OFFSET = 26;
    private const int PAGES_OFFSET = 29;
    private const int MODULO_OFFSET = 30;
    private const int EXECUTE_PAGE_OFFSET = 32;
    private const int EXECUTE_ADDRESS_OFFSET = 33;
    private const int NO_EXECUTE_PAGE = 0xFF;

    public string $label;
    public ?int $declaredLength;
    public int $headerLength;

    public function __construct(
        public SamFileType $type,
        public SamAddress $start,
        /** Whole 16K pages of the length, and the bytes left over. */
        public int $pages,
        public int $modulo,
        public ?SamAddress $execute,
    ) {
        $this->label = $type->label();
        $this->headerLength = $type->hasSamHeader() ? self::HEADER_LENGTH : 0;
        $this->declaredLength = $type->hasSamHeader()
            ? $this->headerLength + $pages * self::PAGE_LENGTH + $modulo
            : null;
    }

    /** @param Binary $metadata bytes 210 to 255 of the record */
    public static function read(SamFileType $type, Binary $metadata): self
    {
        // The start page and the address that follows it are read in one go.
        $reader = $metadata->reader(self::START_PAGE_OFFSET);
        $start = new SamAddress(page: $reader->readByte(), address: $reader->readWord());
        $pages = $metadata->byteAt(self::PAGES_OFFSET);
        $modulo = $metadata->reader(self::MODULO_OFFSET)->readWord();

        return new self(
            type: $type,
            start: $start,
            pages: $pages,
            modulo: $modulo,
            execute: self::executeAddress($metadata),
        );
    }

    private static function executeAddress(Binary $metadata): ?SamAddress
    {
        $page = $metadata->byteAt(self::EXECUTE_PAGE_OFFSET);
        if ($page === self::NO_EXECUTE_PAGE) {
            return null;
        }

        return new SamAddress(
            page: $page,
            address: $metadata->reader(self::EXECUTE_ADDRESS_OFFSET)->readWord(),
        );
    }
}
