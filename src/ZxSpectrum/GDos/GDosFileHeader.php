<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\GDos;

use ZxFiles\Binary\Binary;
use ZxFiles\ZxSpectrum\SpectrumFileType;

/**
 * The nine bytes that open a BASIC, array, CODE or SCREEN$ file, and which the catalogue
 * repeats at bytes 211 to 219 of the entry.
 *
 *   0  1  ZX Spectrum file type
 *   1  2  payload length
 *   3  2  start address, or the first parameter
 *   5  2  second parameter
 *   7  2  auto-start line or address
 *
 * Words are little-endian here, unlike the sector count in the catalogue.
 */
final readonly class GDosFileHeader
{
    public const int LENGTH = 9;

    public function __construct(
        public ?SpectrumFileType $type,
        public int $payloadLength,
        public int $startAddress,
        public int $secondParameter,
        public int $autoStart,
    ) {
    }

    public static function read(Binary $binary, int $offset = 0): self
    {
        $reader = $binary->reader($offset);

        return new self(
            type: SpectrumFileType::tryFrom($reader->readByte()),
            payloadLength: $reader->readWord(),
            startAddress: $reader->readWord(),
            secondParameter: $reader->readWord(),
            autoStart: $reader->readWord(),
        );
    }

    /** Length of the file as stored: the payload plus this header. */
    public function storedLength(): int
    {
        return $this->payloadLength + self::LENGTH;
    }

    public function hasAutoStart(): bool
    {
        return $this->autoStart !== 0 && $this->autoStart !== 0xFFFF;
    }
}
