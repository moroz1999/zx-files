<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\Binary\BinaryReader;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\Detection;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * TZX keeps the structure and timing of the original recording, so it can describe custom
 * and turbo loaders that TAP cannot. Only the three block types that carry loadable bytes
 * are decoded; every other block is skipped by its declared or fixed size.
 */
final readonly class TzxParser implements ContainerParser
{
    public ContainerFormat $format;

    public const string SIGNATURE = "ZXTape!\x1A";

    private const int VERSION_OFFSET = 8;
    private const int FIRST_BLOCK_OFFSET = 10;

    public function __construct(
        private TapeBlockReader $blockReader = new TapeBlockReader(),
        private TapeFileAssembler $assembler = new TapeFileAssembler(),
    ) {
        $this->format = ContainerFormat::Tzx;
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        return $binary->slice(0, strlen(self::SIGNATURE)) === self::SIGNATURE ? $this->detected(Confidence::Certain) : null;
    }

    #[Override]
    public function parse(Binary $binary): Tape
    {
        if ($this->detect($binary) === null) {
            throw InvalidContainerException::signatureMismatch('TZX', 'ZXTape!');
        }

        $reader = $binary->reader(self::FIRST_BLOCK_OFFSET);
        $blocks = [];
        while ($reader->hasMore()) {
            $blockId = TzxBlockId::tryFrom($reader->readByte());
            if ($blockId === null) {
                // An unknown id makes the remaining structure unreadable, but everything
                // collected so far stays valid.
                break;
            }

            $reader->skip($blockId->preambleSize());
            $layout = $blockId->dataLayout();
            if ($layout === null) {
                $this->skipBlock($reader, $blockId);
                continue;
            }

            $block = $this->blockReader->read($reader, $layout);
            if ($block !== null) {
                $blocks[] = $block;
            }
        }

        return new Tape(
            files: $this->assembler->assemble($binary, $blocks),
            blocks: $blocks,
            formatVersion: $this->readVersion($binary),
        );
    }

    private function skipBlock(BinaryReader $reader, TzxBlockId $blockId): void
    {
        match ($blockId) {
            TzxBlockId::DirectRecording => $reader->skip($reader->readTriplet()),
            TzxBlockId::PureTone => $reader->skip(4),
            TzxBlockId::PulseSequence => $reader->skip($reader->readByte() * 2),
            TzxBlockId::CswRecording,
            TzxBlockId::GeneralizedData,
            TzxBlockId::StopTapeIn48kMode,
            TzxBlockId::SetSignalLevel,
            TzxBlockId::CustomInfo => $this->skipSizedBlock($reader, $blockId),
            TzxBlockId::Pause, TzxBlockId::JumpToBlock, TzxBlockId::LoopStart => $reader->skip(2),
            TzxBlockId::GroupStart, TzxBlockId::TextDescription => $reader->skip($reader->readByte()),
            TzxBlockId::MessageBlock => $this->skipMessage($reader),
            TzxBlockId::CallSequence => $reader->skip($reader->readWord() * 2),
            TzxBlockId::SelectBlock, TzxBlockId::ArchiveInfo => $reader->skip($reader->readWord()),
            TzxBlockId::HardwareType => $reader->skip($reader->readByte() * 3),
            TzxBlockId::Glue => $reader->skip(9),
            // Group end, loop end and return carry no payload of their own.
            default => null,
        };
    }

    private function skipSizedBlock(BinaryReader $reader, TzxBlockId $blockId): void
    {
        if ($blockId === TzxBlockId::CustomInfo) {
            // 10 bytes of identification string precede the length.
            $reader->skip(10);
        }

        $reader->skip($reader->readDWord());
    }

    /** A message block starts with a display time byte, then the length of the text. */
    private function skipMessage(BinaryReader $reader): void
    {
        $reader->skip(1);
        $reader->skip($reader->readByte());
    }

    private function readVersion(Binary $binary): string
    {
        return $binary->byteAt(self::VERSION_OFFSET) . '.' . sprintf('%02d', $binary->byteAt(self::VERSION_OFFSET + 1));
    }

    private function detected(Confidence $confidence): Detection
    {
        return new Detection(Platform::ZxSpectrum, System::ZxRomTape, ContainerFormat::Tzx, $confidence);
    }
}
