<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * A parsed tape. There is no file system on a tape, so every file sits in the root and the
 * raw block sequence stays available for callers that care about the recording itself.
 */
final readonly class Tape implements FileContainer
{
    public Directory $root;

    /**
     * @param list<TapeFile> $files
     * @param list<TapeBlock> $blocks
     */
    public function __construct(
        public array $files,
        public array $blocks = [],
        public ?string $formatVersion = null,
        public string $label = '',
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
}
