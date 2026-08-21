<?php

declare(strict_types=1);

namespace ZxFiles\SamCoupe\SamDos;

use Override;
use ZxFiles\Mgt\CatalogueEntry;
use ZxFiles\Mgt\MgtDialect;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * SAMDOS on a SAM Coupé, and MasterDOS with it: the same catalogue as GDOS, with its own
 * file types and its own way of writing a length.
 *
 * Which of the two wrote the disk is not recorded anywhere, so both are reported as SAMDOS.
 * MasterDOS adds subdirectories and timestamps to the same records; neither is read here.
 */
final readonly class SamDosDialect implements MgtDialect
{
    #[Override]
    public function platform(): Platform
    {
        return Platform::SamCoupe;
    }

    #[Override]
    public function system(): System
    {
        return System::SamDos;
    }

    #[Override]
    public function claims(CatalogueEntry $entry): bool
    {
        return SamFileType::tryFrom($entry->rawType) !== null;
    }

    #[Override]
    public function info(CatalogueEntry $entry): ?SamFileInfo
    {
        $type = SamFileType::tryFrom($entry->rawType);
        if ($type === null) {
            return null;
        }

        return SamFileInfo::read($type, $entry->metadata);
    }
}
