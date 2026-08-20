<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\OpusDos;

use ZxFiles\Binary\Binary;
use ZxFiles\ZxSpectrum\SpectrumFileType;

/**
 * The seven bytes Opus DOS writes in front of a file saved with SAVE. It is the ZX Spectrum
 * cassette header minus the ten byte name, which the catalogue already holds.
 *
 *   0  1  file type
 *   1  2  length of the data
 *   3  2  first parameter — auto-start line, or the load address for code
 *   5  2  second parameter — start of the variable area
 *
 * A file written as a stream through OPEN # carries no header at all, so this is read only
 * when the bytes actually agree with the catalogue.
 */
final readonly class SpectrumFileHeader
{
    public const int LENGTH = 7;

    public function __construct(
        public SpectrumFileType $type,
        public int $dataLength,
        public int $firstParameter,
        public int $secondParameter,
    ) {
    }

    /**
     * @param int $fileLength length of the whole file, header included, from the catalogue
     */
    public static function read(Binary $file, int $fileLength): ?self
    {
        if ($fileLength <= self::LENGTH) {
            return null;
        }

        $reader = $file->reader();
        $type = SpectrumFileType::tryFrom($reader->readByte());
        $dataLength = $reader->readWord();
        if ($type === null || $dataLength !== $fileLength - self::LENGTH) {
            // Not a saved file: the bytes do not describe what the catalogue holds.
            return null;
        }

        return new self(
            type: $type,
            dataLength: $dataLength,
            firstParameter: $reader->readWord(),
            secondParameter: $reader->readWord(),
        );
    }

    public function startAddress(): ?int
    {
        return $this->type === SpectrumFileType::Code ? $this->firstParameter : null;
    }

    public function autoStartLine(): ?int
    {
        return $this->type === SpectrumFileType::Program && $this->firstParameter < 32768
            ? $this->firstParameter
            : null;
    }
}
