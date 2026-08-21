<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\GDos;

use Override;
use ZxFiles\Mgt\CatalogueEntry;
use ZxFiles\Mgt\MgtDialect;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * GDOS, and G+DOS on the +D — the same file system for reading purposes. It owns the types
 * up to 13, the last two of which UNI-DOS added; everything above belongs to the SAM Coupé.
 */
final readonly class GDosDialect implements MgtDialect
{
    #[Override]
    public function platform(): Platform
    {
        return Platform::ZxSpectrum;
    }

    #[Override]
    public function system(): System
    {
        return System::GDos;
    }

    #[Override]
    public function claims(CatalogueEntry $entry): bool
    {
        return $this->fileType($entry) !== null;
    }

    #[Override]
    public function info(CatalogueEntry $entry): ?GDosFileInfo
    {
        $type = $this->fileType($entry);
        if ($type === null) {
            return null;
        }

        return GDosFileInfo::read($type, $entry->metadata);
    }

    /** An erased record keeps no type, so it belongs to no system. */
    private function fileType(CatalogueEntry $entry): ?GDosFileType
    {
        $type = GDosFileType::tryFrom($entry->rawType);

        return $type === GDosFileType::Erased ? null : $type;
    }
}
