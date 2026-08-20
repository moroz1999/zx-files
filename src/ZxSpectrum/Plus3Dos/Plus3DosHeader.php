<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Plus3Dos;

use ZxFiles\Binary\Binary;
use ZxFiles\ZxSpectrum\SpectrumFileType;

/**
 * The 128 byte header +3DOS puts in front of a file it saved itself. Files written by CP/M
 * programs have none, which is why every field here is optional to the caller.
 */
final readonly class Plus3DosHeader
{
    public const int LENGTH = 128;
    public const string SIGNATURE = 'PLUS3DOS';

    public function __construct(
        public ?SpectrumFileType $type,
        /** Length of the file including this header, as the header declares it. */
        public int $declaredLength,
        public int $dataLength,
        public int $firstParameter,
        public int $secondParameter,
        public int $issue,
        public int $version,
        public bool $isChecksumValid,
    ) {
    }

    public static function read(Binary $binary, int $offset = 0): ?self
    {
        if ($binary->slice($offset, strlen(self::SIGNATURE)) !== self::SIGNATURE) {
            return null;
        }

        $reader = $binary->reader($offset + 9);

        return new self(
            type: SpectrumFileType::tryFrom($binary->byteAt($offset + 15)),
            issue: $reader->readByte(),
            version: $reader->readByte(),
            declaredLength: $reader->readDWord(),
            dataLength: $binary->byteAt($offset + 16) | $binary->byteAt($offset + 17) << 8,
            firstParameter: $binary->byteAt($offset + 18) | $binary->byteAt($offset + 19) << 8,
            secondParameter: $binary->byteAt($offset + 20) | $binary->byteAt($offset + 21) << 8,
            isChecksumValid: self::checksum($binary, $offset) === $binary->byteAt($offset + 127),
        );
    }

    private static function checksum(Binary $binary, int $offset): int
    {
        $sum = 0;
        for ($index = 0; $index < 127; $index++) {
            $sum += $binary->byteAt($offset + $index);
        }

        return $sum & 0xFF;
    }

    /** Start address for code, auto-start line for a program. */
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
