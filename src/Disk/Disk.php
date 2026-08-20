<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

/**
 * Parsed TR-DOS container: catalogue, disk geometry, and free space.
 */
final readonly class Disk
{
    /**
     * @param list<DiskFile> $files
     */
    public function __construct(
        public ?DiskType $type,
        public string $label,
        public array $files,
        public int $declaredFilesCount,
        public int $deletedFilesCount,
        public int $freeSectors,
        public DiskPlacement $firstFreeSpace,
    ) {
    }

    public function file(string $fullName): ?DiskFile
    {
        foreach ($this->files as $file) {
            if ($file->fullName() === $fullName) {
                return $file;
            }
        }

        return null;
    }

    /**
     * @return list<DiskFile>
     */
    public function activeFiles(): array
    {
        return array_values(array_filter($this->files, static fn(DiskFile $file): bool => !$file->isDeleted));
    }

    public function sides(): ?int
    {
        return $this->type?->sides();
    }

    public function tracks(): ?int
    {
        return $this->type?->tracks();
    }
}
