<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Plus3Dos;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * A +3DOS catalogue. CP/M has no directory tree, but it does have user areas: files of user
 * 0 sit in the root, and every other user area appears as a directory named after it.
 */
final readonly class Plus3DosVolume implements FileContainer
{
    public Directory $root;

    /**
     * @param list<Plus3DosFile> $files
     */
    public function __construct(
        public string $label,
        public array $files,
        public DiskSpecification $specification,
        public DiskFormat $diskFormat = DiskFormat::Plus3,
    ) {
        $this->root = $this->buildRoot($files);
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
     * @param list<Plus3DosFile> $files
     */
    private function buildRoot(array $files): Directory
    {
        $byUser = [];
        foreach ($files as $file) {
            $byUser[$file->user][] = $file;
        }

        $userDirectories = [];
        foreach ($byUser as $user => $userFiles) {
            if ($user === 0) {
                continue;
            }
            $userDirectories[] = new Directory(
                name: (string)$user,
                files: array_values($userFiles),
                path: (string)$user,
            );
        }

        return new Directory(
            name: '',
            files: array_values($byUser[0] ?? []),
            directories: $userDirectories,
        );
    }
}
