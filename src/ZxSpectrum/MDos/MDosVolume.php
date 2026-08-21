<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * A Didaktik D40 or D80 disk. The catalogue is flat and holds 128 records; files are chained
 * through the FAT, so nothing has to be contiguous.
 *
 * Unlike most systems here MDOS does name its disks, and keeps a random number beside the
 * name so two disks called the same can be told apart.
 */
final readonly class MDosVolume implements FileContainer
{
    public Directory $root;

    /**
     * @param list<MDosFile> $files
     */
    public function __construct(
        public string $label,
        public array $files,
        public int $id,
        public int $tracks,
        public int $sides,
        public int $sectorsPerTrack,
        public int $totalSectors,
        public int $freeSectors,
        public int $badSectors,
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

    public function freeBytes(): int
    {
        return $this->freeSectors * MDosGeometry::SECTOR_LENGTH;
    }
}
