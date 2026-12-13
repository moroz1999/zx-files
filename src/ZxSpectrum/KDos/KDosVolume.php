<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\KDos;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * A Kempston Disc disk: a flat catalogue of files kept in contiguous blocks.
 */
final readonly class KDosVolume implements FileContainer
{
    public Directory $root;

    /**
     * @param list<KDosFile> $files
     */
    public function __construct(
        public string $label,
        public array $files,
        public int $totalBlocks,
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
}
