<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\KDos;

use ZxFiles\Binary\Binary;
use ZxFiles\ZxSpectrum\SpectrumFileType;

/**
 * One 32 byte record of the catalogue. Its fields are those of a ZX Spectrum tape header,
 * followed by where the file lies: K-DOS keeps a file in contiguous blocks.
 *
 * @internal
 */
final readonly class CatalogueEntry
{
    public const int LENGTH = 32;

    private const int STATUS_OFFSET = 0;
    private const int TYPE_OFFSET = 2;
    private const int NAME_OFFSET = 3;
    private const int NAME_LENGTH = 10;
    private const int DATA_LENGTH_OFFSET = 13;
    private const int PARAMETER_OFFSET = 15;
    private const int SECOND_PARAMETER_OFFSET = 17;
    private const int FIRST_BLOCK_OFFSET = 23;
    /** A record in use starts with zero; a never used one keeps the 0xA5 of formatting. */
    private const int IN_USE = 0;
    /** Ten characters of printable ASCII: what K-DOS lets a name be typed in. */
    private const string PRINTABLE_NAME = '/^[\x20-\x7E]{10}$/';

    public function __construct(
        public bool $isInUse,
        public ?SpectrumFileType $type,
        public string $rawName,
        public int $length,
        public int $parameter,
        public int $secondParameter,
        public int $firstBlock,
    ) {
    }

    public static function read(Binary $record): self
    {
        return new self(
            isInUse: $record->byteAt(self::STATUS_OFFSET) === self::IN_USE,
            type: SpectrumFileType::tryFrom($record->byteAt(self::TYPE_OFFSET)),
            rawName: $record->slice(self::NAME_OFFSET, self::NAME_LENGTH),
            length: $record->reader(self::DATA_LENGTH_OFFSET)->readWord(),
            parameter: $record->reader(self::PARAMETER_OFFSET)->readWord(),
            secondParameter: $record->reader(self::SECOND_PARAMETER_OFFSET)->readWord(),
            firstBlock: $record->reader(self::FIRST_BLOCK_OFFSET)->readWord(),
        );
    }

    /** A record holding a file: in use, of a type the ROM knows, with a printable name. */
    public function isFile(): bool
    {
        $hasName = trim($this->rawName) !== '';
        $isPrintable = preg_match(self::PRINTABLE_NAME, $this->rawName) === 1;

        return $this->isInUse && $this->type !== null && $hasName && $isPrintable;
    }
}
