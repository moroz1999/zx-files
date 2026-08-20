<?php

declare(strict_types=1);

namespace ZxFiles\Media;

use ZxFiles\Binary\Binary;
use ZxFiles\Binary\BinarySlice;

/**
 * A media image whose bytes are a straight dump of the disk surface, sector after sector —
 * the layout used by TRD and by the SAM Coupé 800K formats.
 *
 * Formats that interleave sector headers with data, such as DSK, will implement the same
 * role differently; that is why file extraction goes through this object instead of doing
 * offset arithmetic inline.
 */
final readonly class RawSectorImage
{
    public function __construct(
        private Binary $binary,
        public SectorGeometry $geometry,
        /** Distance between the start of the image and the start of the surface it describes. */
        private int $baseOffset = 0,
    ) {
    }

    public function read(SectorAddress $address, int $length): BinarySlice
    {
        return $this->binary->sliceAt($this->baseOffset + $this->geometry->byteOffset($address), $length);
    }

    public function readSectors(SectorAddress $address, int $sectors): BinarySlice
    {
        return $this->read($address, $sectors * $this->geometry->sectorLength);
    }
}
