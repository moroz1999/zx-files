<?php

declare(strict_types=1);

namespace ZxFiles\CpM;

use ZxFiles\Binary\Binary;
use ZxFiles\Binary\ByteSequence;
use ZxFiles\Binary\ByteSource;

/**
 * Reads a CP/M directory and joins its entries back into files.
 *
 * A CP/M file is described by as many directory entries as it needs: each one covers a run
 * of logical extents and lists the allocation blocks holding them. Entries of the same file
 * are matched by user number and name, then ordered by extent.
 */
final readonly class CpMDirectoryReader
{
    public function __construct(private DirectoryEntryReader $entryReader = new DirectoryEntryReader())
    {
    }

    /**
     * @param callable(int): ByteSource $blockReader resolves an allocation block to its bytes
     *
     * @return list<CpMFile>
     */
    public function read(Binary $directory, DiskParameterBlock $parameters, callable $blockReader): array
    {
        /** @var array<string, list<DirectoryEntry>> $entriesByFile */
        $entriesByFile = [];
        $order = [];

        $reader = $directory->reader();
        for ($index = 0; $index < $parameters->directoryEntries; $index++) {
            $entry = $this->entryReader->read($reader, $parameters);
            if ($entry === null) {
                break;
            }
            if (!$entry->isFile() || $entry->name === '') {
                continue;
            }

            $key = $entry->user() . ':' . $entry->fullName();
            if (!isset($entriesByFile[$key])) {
                $entriesByFile[$key] = [];
                $order[] = $key;
            }
            $entriesByFile[$key][] = $entry;
        }

        $files = [];
        foreach ($order as $key) {
            $files[] = $this->assemble($entriesByFile[$key], $parameters, $blockReader);
        }

        return $files;
    }

    /**
     * @param list<DirectoryEntry> $entries
     * @param callable(int): ByteSource $blockReader
     */
    private function assemble(array $entries, DiskParameterBlock $parameters, callable $blockReader): CpMFile
    {
        usort($entries, static fn(DirectoryEntry $a, DirectoryEntry $b): int => $a->extent <=> $b->extent);

        $parts = [];
        $size = 0;
        $extentMask = $parameters->extentMask();

        foreach ($entries as $entry) {
            foreach ($entry->blocks as $block) {
                $parts[] = $blockReader($block);
            }

            // The extent number of an entry counts 16 KB logical extents; the record count
            // applies to the last one it covers.
            $baseExtent = $entry->extent & ~$extentMask;
            $entryBytes = ($entry->extent & $extentMask) * 16384 + $entry->byteCount();
            $size = max($size, $baseExtent * 16384 + $entryBytes);
        }

        $first = $entries[0];

        return new CpMFile(
            user: $first->user(),
            name: $first->name,
            extension: $first->extension,
            size: $size,
            isReadOnly: $first->isReadOnly,
            isSystem: $first->isSystem,
            isArchived: $first->isArchived,
            data: new ByteSequence($parts, $size),
        );
    }
}
