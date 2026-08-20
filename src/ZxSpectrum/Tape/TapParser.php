<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\Detection;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * TAP is nothing but consecutive length prefixed blocks, with no container header
 * and no terminator — which also means it has no signature to detect.
 */
final readonly class TapParser implements ContainerParser
{
    public ContainerFormat $format;

    private const int MINIMAL_BLOCK_SIZE = 3;

    public function __construct(
        private TapeBlockReader $blockReader = new TapeBlockReader(),
        private TapeFileAssembler $assembler = new TapeFileAssembler(),
    ) {
        $this->format = ContainerFormat::Tap;
    }

    /**
     * Without a signature the only evidence is structural: the first block must declare a
     * plausible length and start with a ROM flag byte.
     */
    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        if ($binary->length < 4) {
            return null;
        }

        $reader = $binary->reader();
        $blockSize = $reader->readWord();
        if ($blockSize < self::MINIMAL_BLOCK_SIZE || $blockSize > $binary->length - 2) {
            return null;
        }

        return TapeBlockType::tryFrom($reader->readByte()) === null ? null : $this->detected(Confidence::Probable);
    }

    #[Override]
    public function parse(Binary $binary): Tape
    {
        $reader = $binary->reader();
        $blocks = [];
        while (($block = $this->blockReader->read($reader)) !== null) {
            $blocks[] = $block;
        }

        return new Tape(
            files: $this->assembler->assemble($binary, $blocks),
            blocks: $blocks,
        );
    }

    private function detected(Confidence $confidence): Detection
    {
        return new Detection(Platform::ZxSpectrum, System::ZxRomTape, ContainerFormat::Tap, $confidence);
    }
}
