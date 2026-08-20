<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use Override;
use ZxFiles\Binary\ByteSource;

/**
 * A surface assembled from decoded tracks.
 *
 * @internal
 */
final readonly class TrackSectorImage implements SectorImage
{
    /**
     * @param array<string, array<int, ByteSource>> $tracks sectors by id, keyed "cylinder:head"
     */
    public function __construct(
        private array $tracks,
        public int $cylinders,
        public int $heads,
    ) {
    }

    #[Override]
    public function sectorIds(int $cylinder, int $head): array
    {
        return array_keys($this->tracks[$cylinder . ':' . $head] ?? []);
    }

    #[Override]
    public function sector(int $cylinder, int $head, int $sectorId): ?ByteSource
    {
        return $this->tracks[$cylinder . ':' . $head][$sectorId] ?? null;
    }
}
