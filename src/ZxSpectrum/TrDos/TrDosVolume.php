<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * A TR-DOS catalogue. TR-DOS is flat, so everything lives in the root directory.
 */
final readonly class TrDosVolume implements FileContainer
{
    public Directory $root;

    /**
     * @param list<TrDosFile> $files
     */
    public function __construct(
        public string $label,
        public array $files,
        public ?DiskType $diskType = null,
        public int $declaredFilesCount = 0,
        public int $deletedFilesCount = 0,
        public int $freeSectors = 0,
    ) {
        $this->root = new Directory(name: '', files: $files);
    }

    #[Override]
    public function files(): array
    {
        return $this->files;
    }

    public function file(string $fullName): ?File
    {
        return $this->root->file($fullName);
    }

    /**
     * @return list<TrDosFile>
     */
    public function activeFiles(): array
    {
        return array_values(array_filter($this->files, static fn(TrDosFile $file): bool => !$file->isDeleted));
    }
}
