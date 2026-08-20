<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use ZxFiles\Binary\Binary;
use ZxFiles\Media\SectorImage;

/**
 * The device as IS-DOS sees it: a flat run of 256 byte blocks. Turning a block number into a
 * place on the surface is the only thing here that knows about tracks and sectors, and the
 * sector numbering table from the boot block is what maps a position along a track onto the
 * physical sector id.
 *
 * @internal
 */
final readonly class BlockDevice
{
    public function __construct(
        private SectorImage $image,
        private BootSector $boot,
    ) {
    }

    public function read(int $block, int $count = 1): string
    {
        $bytes = '';
        for ($index = 0; $index < $count; $index++) {
            $bytes .= $this->readBlock($block + $index);
        }

        return $bytes;
    }

    public function readBytes(int $block, int $length): string
    {
        $blocks = (int)ceil($length / BootSector::BLOCK_SIZE);

        return substr($this->read($block, $blocks), 0, $length);
    }

    public function readBinary(int $block, int $count = 1): Binary
    {
        return Binary::fromString($this->read($block, $count));
    }

    private function readBlock(int $block): string
    {
        if ($block < 0 || $block >= $this->boot->totalBlocks) {
            return str_repeat("\x00", BootSector::BLOCK_SIZE);
        }

        $blocksPerSector = $this->boot->blocksPerSector();
        $sectorIndex = intdiv($block, $blocksPerSector);
        $positionInTrack = $sectorIndex % $this->boot->sectorsPerTrack;
        $logicalTrack = intdiv($sectorIndex, $this->boot->sectorsPerTrack);

        $sector = $this->image->sector(
            cylinder: intdiv($logicalTrack, $this->boot->sides),
            head: $logicalTrack % $this->boot->sides,
            sectorId: $this->boot->sectorIds[$positionInTrack] ?? 0,
        );
        if ($sector === null) {
            return str_repeat("\x00", BootSector::BLOCK_SIZE);
        }

        return str_pad(
            substr($sector->bytes(), ($block % $blocksPerSector) * BootSector::BLOCK_SIZE, BootSector::BLOCK_SIZE),
            BootSector::BLOCK_SIZE,
            "\x00",
        );
    }
}
