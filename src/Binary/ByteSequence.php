<?php

declare(strict_types=1);

namespace ZxFiles\Binary;

use Override;

/**
 * A file assembled from several regions of a container, in the order the file system chains
 * them. Used by block allocated systems such as CP/M, where nothing guarantees that a file
 * occupies one contiguous run.
 */
final readonly class ByteSequence implements ByteSource
{
    public int $length;

    /**
     * @param list<ByteSource> $parts
     * @param int|null $length total length of the file, when it is shorter than its blocks
     */
    public function __construct(
        private array $parts,
        ?int $length = null,
    ) {
        $available = array_sum(array_map(static fn(ByteSource $part): int => $part->length, $parts));
        $this->length = $length ?? $available;
    }

    #[Override]
    public function bytes(): string
    {
        $bytes = '';
        foreach ($this->parts as $part) {
            $bytes .= $part->bytes();
            if (strlen($bytes) >= $this->length) {
                break;
            }
        }

        return substr($bytes, 0, $this->length);
    }

    #[Override]
    public function isTruncated(): bool
    {
        $available = 0;
        foreach ($this->parts as $part) {
            if ($part->isTruncated()) {
                return true;
            }
            $available += $part->length;
        }

        return $available < $this->length;
    }
}
