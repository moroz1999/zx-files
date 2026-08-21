<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\Media\SectorImage;

/**
 * The bytes of an MDOS file, resolved only when asked for: the sectors the FAT chains, cut
 * to the length the record declares. Nothing is stored in the sectors themselves — the whole
 * 512 bytes are file — so a file is its chain and nothing more.
 */
final readonly class MDosFileData implements ByteSource
{
    public int $length;

    /**
     * @param list<int> $sectors the file's sectors, in chain order
     */
    public function __construct(
        private SectorImage $image,
        private MDosGeometry $geometry,
        private array $sectors,
        int $length,
    ) {
        $this->length = $length;
    }

    #[Override]
    public function bytes(): string
    {
        $bytes = '';
        foreach ($this->sectors as $sector) {
            $source = $this->geometry->sectorAt($this->image, $sector);
            if ($source === null) {
                break;
            }

            $bytes .= $source->bytes();
            if (strlen($bytes) >= $this->length) {
                break;
            }
        }

        return substr($bytes, 0, $this->length);
    }

    #[Override]
    public function isTruncated(): bool
    {
        return strlen($this->bytes()) < $this->length;
    }
}
