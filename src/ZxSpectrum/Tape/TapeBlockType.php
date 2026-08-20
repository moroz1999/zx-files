<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

/**
 * Flag byte of a ROM style tape block.
 */
enum TapeBlockType: int
{
    case Header = 0x00;
    case Data = 0xFF;
}
