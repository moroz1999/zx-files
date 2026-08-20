<?php

declare(strict_types=1);

namespace ZxFiles\Archive\Tar;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * A parsed tar archive. Unlike the disk containers, a tar carries a path per file, so the
 * directory tree here is a real tree.
 */
final readonly class TarArchive implements FileContainer
{
    /**
     * @param list<TarFile> $files
     */
    public function __construct(
        public string $label,
        public array $files,
        public Directory $root,
    ) {
    }

    #[Override]
    public function files(): array
    {
        return $this->files;
    }

    public function file(string $path): ?File
    {
        $found = $this->root->find($path);

        return $found instanceof File ? $found : null;
    }
}
