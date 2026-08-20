<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\Binary\ByteSource;

/**
 * A dump with no header at all: sectors in order along a track, tracks in the order the
 * layout prescribes. TRD, MGT and OPD are all this shape; only the geometry differs, and
 * since nothing in the file declares it, the length is the only fingerprint there is.
 *
 * @internal
 */
final readonly class RawImageReader implements MediaImageReader
{
    public function __construct(
        public int $cylinders,
        public int $heads,
        public int $sectorsPerTrack,
        public int $sectorSize = 512,
        public ImageLayout $layout = ImageLayout::SidesInterleaved,
        /** Sector ids start here; +D and Opus number from one, TR-DOS from zero. */
        public int $firstSectorId = 1,
    ) {
    }

    public function imageLength(): int
    {
        return $this->cylinders * $this->heads * $this->sectorsPerTrack * $this->sectorSize;
    }

    #[Override]
    public function supports(Binary $binary): bool
    {
        return $binary->length === $this->imageLength();
    }

    #[Override]
    public function read(Binary $binary): SectorImage
    {
        $tracks = [];
        for ($cylinder = 0; $cylinder < $this->cylinders; $cylinder++) {
            for ($head = 0; $head < $this->heads; $head++) {
                $trackIndex = $this->layout->trackIndex($cylinder, $head, $this->cylinders, $this->heads);
                $trackOffset = $trackIndex * $this->sectorsPerTrack * $this->sectorSize;

                $sectors = [];
                for ($sector = 0; $sector < $this->sectorsPerTrack; $sector++) {
                    $sectors[$this->firstSectorId + $sector] = $binary->sliceAt(
                        $trackOffset + $sector * $this->sectorSize,
                        $this->sectorSize,
                    );
                }

                $tracks[$cylinder . ':' . $head] = $sectors;
            }
        }

        return new TrackSectorImage($tracks, $this->cylinders, $this->heads);
    }
}
