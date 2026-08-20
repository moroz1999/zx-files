<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\TrDos;

use ZxFiles\Media\SectorAddress;
use ZxFiles\ZxSpectrum\TrDos\Info\TrDosFileInfo;

/**
 * One decoded TR-DOS catalogue entry, before it is bound to a position in the container.
 */
final readonly class CatalogueEntry
{
    public function __construct(
        public string $name,
        public string $extension,
        public ?TrDosFileType $type,
        public TrDosFileInfo $info,
        public int $sectorsLength,
        public int $dataLength,
        public bool $isDeleted,
        public ?SectorAddress $address,
    ) {
    }
}
