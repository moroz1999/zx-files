<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use Override;
use ZxFiles\Binary\ByteSource;

/**
 * The bytes of an IS-DOS file, resolved only when asked for: one run of blocks for a
 * continuous file, or every run listed in its segment table.
 */
final readonly class IsDosFileData implements ByteSource
{
    public int $length;

    public function __construct(
        private BlockDevice $device,
        private CatalogueEntry $entry,
    ) {
        $this->length = $entry->length;
    }

    #[Override]
    public function bytes(): string
    {
        if ($this->entry->status->isContinuous()) {
            return $this->device->readBytes($this->entry->block, $this->length);
        }

        $table = SegmentTable::read($this->device->readBinary($this->entry->block));
        $bytes = '';
        foreach ($table->segments as $segment) {
            $bytes .= $this->device->read($segment['block'], $segment['blocks']);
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
