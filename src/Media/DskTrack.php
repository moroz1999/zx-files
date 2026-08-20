<?php

declare(strict_types=1);

namespace ZxFiles\Media;

/**
 * One track of a DSK image: where each of its sectors lives inside the file.
 *
 * @internal
 */
final readonly class DskTrack
{
    /**
     * @param array<int, array{offset: int, length: int}> $sectors keyed by sector id
     */
    public function __construct(
        public int $track,
        public int $side,
        public array $sectors,
    ) {
    }

    /**
     * @return list<int> sector ids in the order they appear on the track
     */
    public function sectorIds(): array
    {
        return array_keys($this->sectors);
    }
}
