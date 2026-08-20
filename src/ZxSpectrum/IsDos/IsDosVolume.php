<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use Override;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;

/**
 * An IS-DOS device. Unlike the other disk systems here, IS-DOS nests: a catalogue holds
 * directories, up to six levels deep.
 */
final readonly class IsDosVolume implements FileContainer
{
    /**
     * @param list<IsDosFile> $files every file on the device, across all directories
     */
    public function __construct(
        public string $label,
        /** The device name in UTF-8; IS-DOS records it in CP866. */
        public string $displayLabel,
        public array $files,
        public Directory $root,
        public BootSector $boot,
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
