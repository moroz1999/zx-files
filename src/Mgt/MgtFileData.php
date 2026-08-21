<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\Media\SectorImage;

/**
 * The bytes of a file, resolved only when asked for: the sectors of its chain, each
 * stripped of the two byte pointer that ends it, cut to the length the catalogue declares.
 */
final readonly class MgtFileData implements ByteSource
{
    public int $length;

    /**
     * @param list<SectorAddress> $addresses the file's sectors, in chain order
     */
    public function __construct(
        private SectorImage $image,
        private array $addresses,
        int $length,
    ) {
        $this->length = $length;
    }

    #[Override]
    public function bytes(): string
    {
        $bytes = '';
        foreach ($this->addresses as $address) {
            $sector = $this->image->sector($address->cylinder, $address->side, $address->sector);
            if ($sector === null) {
                break;
            }

            $bytes .= substr($sector->bytes(), 0, MgtGeometry::SECTOR_DATA_LENGTH);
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
