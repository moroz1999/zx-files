<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\OpusDos;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * An Opus DOS disk. The catalogue is flat, files occupy contiguous runs of blocks, and free
 * space is whatever is left between them — there is no allocation map anywhere.
 */
final readonly class OpusVolume implements FileContainer
{
    public Directory $root;

    /**
     * @param list<OpusFile> $files
     */
    public function __construct(
        public string $label,
        public array $files,
        public int $totalBlocks,
        public int $blockSize,
        public int $sides,
    ) {
        $this->root = new Directory(name: '', files: $files);
    }

    #[Override]
    public function files(): array
    {
        return $this->files;
    }

    public function file(string $name): ?File
    {
        return $this->root->file($name);
    }

    /**
     * Blocks not covered by any file. Opus keeps no free space map: deleting a file removes
     * its record, and the space it held simply becomes a gap between the remaining runs.
     */
    public function freeBlocks(): int
    {
        $used = 0;
        foreach ($this->files as $file) {
            $used += $file->blocks;
        }

        return $this->totalBlocks - $used;
    }
}
