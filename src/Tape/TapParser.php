<?php

declare(strict_types=1);

namespace ZxFiles\Tape;

use Override;
use ZxFiles\Binary\Binary;

/**
 * TAP is nothing but consecutive length prefixed blocks, with no container header
 * and no terminator.
 */
final readonly class TapParser implements TapeImageParser
{
    public function __construct(
        private TapeBlockReader $blockReader = new TapeBlockReader(),
        private TapeFileAssembler $assembler = new TapeFileAssembler(),
    ) {
    }

    #[Override]
    public function supports(Binary $binary): bool
    {
        return $binary->length > 0;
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
}
