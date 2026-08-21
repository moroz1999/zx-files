<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use ZxFiles\Binary\Binary;
use ZxFiles\Media\SectorImage;

/**
 * Reads the whole catalogue off a disk surface: 80 records on tracks 0 to 3 of side 0, two
 * to a sector.
 *
 * Nothing here knows which system wrote the disk — the records are the same on all of them —
 * so both the file systems and the container parser share one reader.
 */
final readonly class CatalogueReader
{
    public function __construct(private CatalogueEntryReader $entryReader = new CatalogueEntryReader())
    {
    }

    public function read(SectorImage $image): MgtCatalogue
    {
        $geometry = MgtGeometry::of($image);

        $entries = [];
        for ($index = 0; $index < MgtGeometry::DIRECTORY_ENTRIES; $index++) {
            $entries[] = $this->readEntry($image, $geometry, $index);
        }

        return new MgtCatalogue($geometry, $entries);
    }

    private function readEntry(SectorImage $image, MgtGeometry $geometry, int $index): CatalogueEntry
    {
        $address = $geometry->entryAddress($index);
        $sector = $image->sector($address->cylinder, $address->side, $address->sector);

        return $this->entryReader->read(
            Binary::fromString($sector?->bytes() ?? ''),
            $geometry->entryOffset($index),
        );
    }
}
