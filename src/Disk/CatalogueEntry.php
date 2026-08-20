<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

use ZxFiles\Disk\Info\DiskFileInfo;

/**
 * One decoded TR-DOS catalogue entry, before it is bound to a position in the container.
 */
final readonly class CatalogueEntry
{
    public function __construct(
        public string $name,
        public string $extension,
        public ?DiskFileType $type,
        public DiskFileInfo $info,
        public int $sectorsLength,
        public int $dataLength,
        public bool $isDeleted,
        public ?DiskPlacement $placement,
    ) {
    }
}
