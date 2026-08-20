<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

use ZxFiles\Binary\Binary;

/**
 * Turns a flat block sequence into files.
 *
 * The ROM scheme pairs a 17 byte header block with the data block that follows it. Blocks
 * that do not fit the scheme — custom loaders, screens, turbo payloads — are still exposed,
 * named data01, data02, and so on, so nothing in the container is silently dropped.
 */
final readonly class TapeFileAssembler
{
    private const string HEADERLESS_NAME_FORMAT = 'data%02d';

    public function __construct(private TapeHeaderReader $headerReader = new TapeHeaderReader())
    {
    }

    /**
     * @param list<TapeBlock> $blocks
     *
     * @return list<TapeFile>
     */
    public function assemble(Binary $binary, array $blocks): array
    {
        $files = [];
        $headerlessCount = 0;
        $index = 0;
        $blockCount = count($blocks);

        while ($index < $blockCount) {
            $block = $blocks[$index++];
            $dataBlock = $blocks[$index] ?? null;

            $header = $this->headerFor($binary, $block);
            if ($header !== null && $dataBlock !== null && !$dataBlock->isHeader()) {
                $index++;
                $files[] = TapeFile::fromHeader(
                    $header,
                    $dataBlock->dataLength,
                    $binary->sliceAt($dataBlock->dataOffset, $dataBlock->dataLength),
                );
                continue;
            }

            $files[] = TapeFile::headerless(
                sprintf(self::HEADERLESS_NAME_FORMAT, ++$headerlessCount),
                $binary->sliceAt($block->dataOffset, $block->dataLength),
            );
        }

        return $files;
    }

    private function headerFor(Binary $binary, TapeBlock $block): ?TapeHeader
    {
        if (!$block->isHeader() || $block->dataLength !== TapeHeaderReader::HEADER_LENGTH) {
            return null;
        }

        return $this->headerReader->read($binary, $block->dataOffset);
    }
}
