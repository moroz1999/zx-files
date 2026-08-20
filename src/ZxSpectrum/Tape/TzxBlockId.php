<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

/**
 * TZX block identifiers as of format revision 1.20.
 */
enum TzxBlockId: int
{
    case StandardSpeedData = 0x10;
    case TurboSpeedData = 0x11;
    case PureTone = 0x12;
    case PulseSequence = 0x13;
    case PureData = 0x14;
    case DirectRecording = 0x15;
    case CswRecording = 0x18;
    case GeneralizedData = 0x19;
    case Pause = 0x20;
    case GroupStart = 0x21;
    case GroupEnd = 0x22;
    case JumpToBlock = 0x23;
    case LoopStart = 0x24;
    case LoopEnd = 0x25;
    case CallSequence = 0x26;
    case ReturnFromSequence = 0x27;
    case SelectBlock = 0x28;
    case StopTapeIn48kMode = 0x2A;
    case SetSignalLevel = 0x2B;
    case TextDescription = 0x30;
    case MessageBlock = 0x31;
    case ArchiveInfo = 0x32;
    case HardwareType = 0x33;
    case CustomInfo = 0x35;
    case Glue = 0x5A;

    /** Blocks that carry loadable bytes, and the framing those bytes use. */
    public function dataLayout(): ?TapeBlockLayout
    {
        return match ($this) {
            self::StandardSpeedData => TapeBlockLayout::Standard,
            self::TurboSpeedData => TapeBlockLayout::Turbo,
            self::PureData => TapeBlockLayout::PureData,
            default => null,
        };
    }

    /** Bytes of timing parameters between the block id and its payload. */
    public function preambleSize(): int
    {
        return match ($this) {
            self::StandardSpeedData => 2,
            self::TurboSpeedData => 15,
            self::PureData => 7,
            self::DirectRecording => 5,
            default => 0,
        };
    }
}
