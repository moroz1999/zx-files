<?php

declare(strict_types=1);

namespace ZxFiles\Tape;

/**
 * Parsed tape container: the files it holds, and the raw block sequence they were built from.
 */
final readonly class Tape
{
    /**
     * @param list<TapeFile> $files
     * @param list<TapeBlock> $blocks
     */
    public function __construct(
        public array $files,
        public array $blocks = [],
        public ?string $formatVersion = null,
    ) {
    }

    public function file(string $fullName): ?TapeFile
    {
        foreach ($this->files as $file) {
            if ($file->fullName() === $fullName) {
                return $file;
            }
        }

        return null;
    }
}
