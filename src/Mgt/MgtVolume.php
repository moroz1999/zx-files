<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * A DISCiPLE, +D or SAM Coupé disk. The catalogue is flat and holds 80 records at most;
 * files are chained sector by sector, so nothing has to be contiguous.
 *
 * None of these systems keeps a disk name or a global allocation map: free space is every
 * data sector that no catalogue record claims.
 */
final readonly class MgtVolume implements FileContainer
{
    public Directory $root;

    /**
     * @param list<MgtFile> $files
     */
    public function __construct(
        public string $label,
        public array $files,
        /** Sectors of the data area; the four directory tracks are not among them. */
        public int $totalSectors,
        public int $usedSectors,
        public int $cylinders,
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

    public function freeSectors(): int
    {
        return $this->totalSectors - $this->usedSectors;
    }

    /**
     * @return list<MgtFile>
     */
    public function deletedFiles(): array
    {
        return array_values(array_filter($this->files, static fn(MgtFile $file): bool => $file->isDeleted));
    }
}
