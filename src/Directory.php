<?php

declare(strict_types=1);

namespace ZxFiles;

/**
 * A directory in a container. Flat systems such as TR-DOS expose everything in the root;
 * hierarchical ones nest, and CP/M user areas map onto directories named after the area.
 */
final readonly class Directory
{
    /**
     * @param list<self> $directories
     * @param list<File> $files
     */
    public function __construct(
        public string $name,
        public array $files = [],
        public array $directories = [],
        public string $path = '',
    ) {
    }

    public function file(string $fullName): ?File
    {
        foreach ($this->files as $file) {
            if ($file->fullName === $fullName) {
                return $file;
            }
        }

        return null;
    }

    public function directory(string $name): ?self
    {
        foreach ($this->directories as $directory) {
            if ($directory->name === $name) {
                return $directory;
            }
        }

        return null;
    }

    /**
     * Resolves a slash separated path against this directory.
     */
    public function find(string $path): File|self|null
    {
        $current = $this;
        $segments = array_values(array_filter(explode('/', $path), static fn(string $s): bool => $s !== ''));

        while ($segments !== []) {
            $segment = array_shift($segments);
            if ($segments === []) {
                return $current->file($segment) ?? $current->directory($segment);
            }

            $current = $current->directory($segment);
            if ($current === null) {
                return null;
            }
        }

        return $current;
    }

    /**
     * @return list<File>
     */
    public function allFiles(): array
    {
        $files = $this->files;
        foreach ($this->directories as $directory) {
            $files = [...$files, ...$directory->allFiles()];
        }

        return $files;
    }
}
