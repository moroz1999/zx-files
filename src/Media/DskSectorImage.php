<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use ZxFiles\Binary\Binary;
use ZxFiles\Binary\BinarySlice;

/**
 * A DSK image: unlike a raw dump, sectors are preceded by track descriptors and carry their
 * own ids, so nothing can be located by multiplication alone.
 *
 * @internal
 */
final readonly class DskSectorImage
{
    /**
     * @param array<string, DskTrack> $tracks keyed by "track:side"
     */
    public function __construct(
        private Binary $binary,
        private array $tracks,
        public int $trackCount,
        public int $sideCount,
    ) {
    }

    public function track(int $track, int $side): ?DskTrack
    {
        return $this->tracks[$track . ':' . $side] ?? null;
    }

    public function sector(int $track, int $side, int $sectorId): ?BinarySlice
    {
        $sector = $this->track($track, $side)?->sectors[$sectorId] ?? null;
        if ($sector === null) {
            return null;
        }

        return $this->binary->sliceAt($sector['offset'], $sector['length']);
    }

    /**
     * The sector ids of the first track, which is what a file system's sector numbering is
     * anchored to — +3DOS counts from 1, AMSDOS from 0x41 or 0xC1.
     *
     * @return list<int>
     */
    public function firstSectorIds(): array
    {
        return $this->track(0, 0)?->sectorIds() ?? [];
    }
}
