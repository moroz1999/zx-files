<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

use ZxFiles\Binary\BinaryReader;

/**
 * Reads one length prefixed data block. Tape dumps are frequently damaged, so every branch
 * here guarantees forward progress: a block is always consumed, even when its length is
 * impossible, and the reader can never be left standing on the same offset twice.
 */
final readonly class TapeBlockReader
{
    /** Smallest meaningful ROM block: flag byte, one data byte, checksum. */
    private const int MINIMAL_ROM_BLOCK_SIZE = 3;
    /** A length of exactly two is a known corruption of the flag plus checksum pair. */
    private const int BROKEN_ROM_BLOCK_SIZE = 2;
    private const int ROM_FRAMING_SIZE = 2;

    public function read(BinaryReader $reader, TapeBlockLayout $layout = TapeBlockLayout::Standard): ?TapeBlock
    {
        if (!$reader->hasMore()) {
            return null;
        }

        $startOffset = $reader->offset();
        $size = $layout->lengthSize() === 3 ? $reader->readTriplet() : $reader->readWord();

        if (!$layout->hasRomFraming()) {
            return $this->readRawBlock($reader, $layout, $startOffset, $size);
        }
        if ($size === self::BROKEN_ROM_BLOCK_SIZE) {
            $size += self::ROM_FRAMING_SIZE;
        }
        if ($size < self::MINIMAL_ROM_BLOCK_SIZE) {
            return $this->skipPadding($reader, $layout, $startOffset);
        }

        return $this->readRomBlock($reader, $layout, $startOffset, $size);
    }

    private function readRomBlock(
        BinaryReader $reader,
        TapeBlockLayout $layout,
        int $startOffset,
        int $size,
    ): TapeBlock {
        $dataLength = $size - self::ROM_FRAMING_SIZE;
        $type = TapeBlockType::tryFrom($reader->readByte());
        if ($type === TapeBlockType::Header && $dataLength !== TapeHeaderReader::HEADER_LENGTH) {
            // Only a 17 byte payload can be a ROM header; anything else is mislabelled data.
            $type = TapeBlockType::Data;
        }

        $dataOffset = $reader->offset();
        $reader->skip($dataLength);
        $checksum = $reader->readByte();

        return new TapeBlock(
            type: $type,
            layout: $layout,
            startOffset: $startOffset,
            size: $size,
            dataOffset: $dataOffset,
            dataLength: $dataLength,
            checksum: $checksum,
        );
    }

    /** Pure data blocks carry no flag byte and no checksum: the whole block is payload. */
    private function readRawBlock(
        BinaryReader $reader,
        TapeBlockLayout $layout,
        int $startOffset,
        int $size,
    ): TapeBlock {
        $dataOffset = $reader->offset();
        $reader->skip($size);

        return new TapeBlock(
            type: TapeBlockType::Data,
            layout: $layout,
            startOffset: $startOffset,
            size: $size,
            dataOffset: $dataOffset,
            dataLength: $size,
        );
    }

    /**
     * A length below the minimum is not a block at all. The zero padding that separates
     * damaged blocks is consumed until the next non-zero byte, and reported as its own block.
     */
    private function skipPadding(BinaryReader $reader, TapeBlockLayout $layout, int $startOffset): TapeBlock
    {
        $paddingLength = 0;
        while ($reader->hasMore() && $reader->peekByte() === 0) {
            $reader->skip(1);
            $paddingLength++;
        }

        return new TapeBlock(
            type: TapeBlockType::Data,
            layout: $layout,
            startOffset: $startOffset,
            size: $paddingLength,
            dataOffset: $reader->offset(),
            dataLength: $paddingLength,
        );
    }
}
