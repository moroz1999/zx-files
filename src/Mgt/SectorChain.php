<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

use ZxFiles\Binary\Binary;
use ZxFiles\Media\SectorImage;

/**
 * The order of a file's sectors. The allocation map says which sectors a file holds; the
 * order comes from a pointer in the last two bytes of every data sector — the next track,
 * with the side in bit 7, and the next sector. A pair of zeroes ends the chain.
 *
 * A damaged pointer must not trap the parser, so a sector is never visited twice and the
 * walk stops at the first address that is not a data sector of this disk.
 *
 * @internal
 */
final readonly class SectorChain
{
    private const int NEXT_TRACK_OFFSET = 0x1FE;

    /**
     * @param list<SectorAddress> $addresses
     * @param bool $isComplete whether the chain ended where it should, at a zero pointer
     */
    public function __construct(
        public array $addresses,
        public bool $isComplete,
    ) {
    }

    public static function read(SectorImage $image, MgtGeometry $geometry, SectorAddress $first): self
    {
        $limit = $geometry->dataSectors();
        $addresses = [];
        $visited = [];
        $address = $first;

        while (count($addresses) < $limit) {
            $isEnd = $address->isEndOfChain();
            if ($isEnd) {
                return new self($addresses, true);
            }

            $key = $address->key();
            $isVisited = isset($visited[$key]);
            if ($isVisited || $geometry->bitIndex($address) === null) {
                break;
            }

            $sector = $image->sector($address->cylinder, $address->side, $address->sector);
            if ($sector === null) {
                break;
            }

            $visited[$key] = true;
            $addresses[] = $address;
            $address = self::nextAddress($sector->bytes());
        }

        return new self($addresses, false);
    }

    public function length(): int
    {
        return count($this->addresses);
    }

    /**
     * Whether the chain agrees with the record that owns it: it ends where it should, and it
     * reaches exactly the sectors the file's own map claims — no more and no fewer.
     *
     * The sector count of the record is deliberately not part of it. The DOS writes the map
     * and the chain as it saves, while the count is one field that a tool building an image
     * can get wrong: in samples/MNEDEMO2.DSK it is one short of both.
     */
    public function agreesWith(CatalogueEntry $entry, MgtGeometry $geometry): bool
    {
        if (!$this->isComplete || $this->length() !== $entry->allocatedSectors()) {
            return false;
        }

        foreach ($this->addresses as $address) {
            $isAllocated = $entry->bitmap->contains($address, $geometry);
            if (!$isAllocated) {
                return false;
            }
        }

        return true;
    }

    private static function nextAddress(string $sector): SectorAddress
    {
        $reader = Binary::fromString($sector)->reader(self::NEXT_TRACK_OFFSET);

        return SectorAddress::fromBytes($reader->readByte(), $reader->readByte());
    }
}
