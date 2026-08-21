<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use ZxFiles\Platform;
use ZxFiles\System;

/**
 * What one system made of the records it wrote.
 *
 * GDOS on a DISCiPLE or +D and SAMDOS on a SAM Coupé keep the same catalogue, the same
 * allocation maps and the same sector chains; they differ only in the type numbers they use
 * and in where a file's length is written. So the engine is shared and the difference is
 * injected — a dialect claims the types it owns and reads the metadata behind them.
 */
interface MgtDialect
{
    public function platform(): Platform;

    public function system(): System;

    /** Whether the record carries a type this system writes. Erased and unknown types are nobody's. */
    public function claims(CatalogueEntry $entry): bool;

    /** What the record says about the file, or null when the type is not one of ours. */
    public function info(CatalogueEntry $entry): ?MgtFileInfo;
}
