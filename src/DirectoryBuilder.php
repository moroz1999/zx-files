<?php

declare(strict_types=1);

namespace ZxFiles;

/**
 * Builds a directory tree out of slash separated paths, for containers that store a path
 * per file instead of a directory structure.
 */
final readonly class DirectoryBuilder
{
    /**
     * @param list<array{path: string, file: File}> $files
     * @param list<string> $directories paths that exist even when they hold no files
     */
    public function build(array $files, array $directories = []): Directory
    {
        return $this->buildDirectory('', '', $this->split($files), $this->splitPaths($directories));
    }

    /**
     * @param list<array{segments: list<string>, file: File}> $files
     * @param list<list<string>> $directories
     */
    private function buildDirectory(string $name, string $path, array $files, array $directories): Directory
    {
        $ownFiles = [];
        /** @var array<string, list<array{segments: list<string>, file: File}>> $nestedFiles */
        $nestedFiles = [];
        /** @var array<string, list<list<string>>> $nestedDirectories */
        $nestedDirectories = [];
        $order = [];

        foreach ($files as $entry) {
            if (count($entry['segments']) === 1) {
                $ownFiles[] = $entry['file'];
                continue;
            }

            $child = array_shift($entry['segments']);
            $order[$child] ??= count($order);
            $nestedFiles[$child][] = $entry;
        }

        foreach ($directories as $segments) {
            if ($segments === []) {
                continue;
            }

            $child = array_shift($segments);
            $order[$child] ??= count($order);
            $nestedFiles[$child] ??= [];
            if ($segments !== []) {
                $nestedDirectories[$child][] = $segments;
            }
        }

        $children = [];
        foreach (array_keys($order) as $child) {
            $childPath = $path === '' ? $child : $path . '/' . $child;
            $children[] = $this->buildDirectory(
                $child,
                $childPath,
                $nestedFiles[$child] ?? [],
                $nestedDirectories[$child] ?? [],
            );
        }

        return new Directory(name: $name, files: $ownFiles, directories: $children, path: $path);
    }

    /**
     * @param list<array{path: string, file: File}> $files
     *
     * @return list<array{segments: list<string>, file: File}>
     */
    private function split(array $files): array
    {
        $split = [];
        foreach ($files as $entry) {
            $segments = $this->segments($entry['path']);
            if ($segments === []) {
                continue;
            }
            $split[] = ['segments' => $segments, 'file' => $entry['file']];
        }

        return $split;
    }

    /**
     * @param list<string> $paths
     *
     * @return list<list<string>>
     */
    private function splitPaths(array $paths): array
    {
        return array_values(array_filter(array_map($this->segments(...), $paths)));
    }

    /**
     * @return list<string>
     */
    private function segments(string $path): array
    {
        return array_values(array_filter(
            explode('/', str_replace('\\', '/', $path)),
            static fn(string $segment): bool => $segment !== '' && $segment !== '.',
        ));
    }
}
