<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\GDos;

use ZxFiles\ZxSpectrum\SpectrumFileType;

/**
 * File types of GDOS and G+DOS. Types 12 and 13 were added by UNI-DOS; the numbering carries
 * on above them on the SAM Coupé, in SamCoupe\SamDos\SamFileType.
 */
enum GDosFileType: int
{
    case Erased = 0;
    case BasicProgram = 1;
    case NumberArray = 2;
    case StringArray = 3;
    case Code = 4;
    case Snapshot48K = 5;
    case MicrodriveImage = 6;
    case Screen = 7;
    case Special = 8;
    case Snapshot128K = 9;
    case OpenType = 10;
    case Execute = 11;
    case UniDosSubdirectory = 12;
    case UniDosCreate = 13;

    public function label(): string
    {
        return match ($this) {
            self::Erased => 'erased',
            self::BasicProgram => 'BASIC',
            self::NumberArray => 'number array',
            self::StringArray => 'string array',
            self::Code => 'CODE',
            self::Snapshot48K => '48K snapshot',
            self::MicrodriveImage => 'Microdrive image',
            self::Screen => 'SCREEN$',
            self::Special => 'SPECIAL',
            self::Snapshot128K => '128K snapshot',
            self::OpenType => 'OPENTYPE',
            self::Execute => 'EXECUTE',
            self::UniDosSubdirectory => 'UNI-DOS subdirectory',
            self::UniDosCreate => 'UNI-DOS create',
        };
    }

    /** These begin with the nine byte ZX Spectrum header; the others do not. */
    public function hasSpectrumHeader(): bool
    {
        return match ($this) {
            self::BasicProgram, self::NumberArray, self::StringArray, self::Code, self::Screen => true,
            default => false,
        };
    }

    public function spectrumType(): ?SpectrumFileType
    {
        return match ($this) {
            self::BasicProgram => SpectrumFileType::Program,
            self::NumberArray => SpectrumFileType::NumberArray,
            self::StringArray => SpectrumFileType::CharacterArray,
            self::Code, self::Screen => SpectrumFileType::Code,
            default => null,
        };
    }
}
