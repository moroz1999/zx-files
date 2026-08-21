<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use ZxFiles\ZxSpectrum\SpectrumFileType;

/**
 * The file types MDOS knows. A record holds one letter and MDOS shows it as an extension
 * after a dot, so a program is free to write a letter of its own there: the disks in the
 * wild carry M, T and D as well, and those are read as files with an unknown type.
 */
enum MDosFileType: string
{
    case BasicProgram = 'P';
    case Code = 'B';
    case NumberArray = 'N';
    case CharacterArray = 'C';
    case Snapshot = 'S';
    case Sequence = 'Q';

    public function label(): string
    {
        return match ($this) {
            self::BasicProgram => 'BASIC',
            self::Code => 'bytes',
            self::NumberArray => 'number array',
            self::CharacterArray => 'character array',
            self::Snapshot => 'snapshot',
            self::Sequence => 'sequence',
        };
    }

    public function spectrumType(): ?SpectrumFileType
    {
        return match ($this) {
            self::BasicProgram => SpectrumFileType::Program,
            self::NumberArray => SpectrumFileType::NumberArray,
            self::CharacterArray => SpectrumFileType::CharacterArray,
            self::Code => SpectrumFileType::Code,
            default => null,
        };
    }
}
