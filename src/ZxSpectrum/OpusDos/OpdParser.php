<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\OpusDos;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\Detection;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * OPD is a plain dump of the sectors of an Opus Discovery disk: no header, no signature,
 * sector 1 to 18 along a track, tracks in cylinder order with sides alternating. Its length
 * is the fingerprint — 40 tracks of 18 sectors of 256 bytes, single or double sided.
 *
 * The first sector of the disk is outside the block space; Opus numbers its blocks from
 * zero starting at the second sector, which is where the catalogue begins.
 */
final readonly class OpdParser implements ContainerParser
{
    public ContainerFormat $format;

    public const int BLOCK_SIZE = 256;
    public const int BLOCKS_PER_TRACK = 18;
    public const int TRACKS = 40;
    public const int SINGLE_SIDED_LENGTH = self::TRACKS * self::BLOCKS_PER_TRACK * self::BLOCK_SIZE;
    public const int DOUBLE_SIDED_LENGTH = self::SINGLE_SIDED_LENGTH * 2;

    /** The first sector holds the system loader and is not part of the block space. */
    private const int SYSTEM_BLOCKS = 1;
    private const int MAXIMUM_ENTRIES = 256;

    public function __construct(private CatalogueEntryReader $entryReader = new CatalogueEntryReader())
    {
        $this->format = ContainerFormat::Opd;
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        $sides = $this->sidesOf($binary);
        if ($sides === null) {
            return null;
        }

        $catalogue = $this->entryReader->read($binary->reader($this->offsetOf(0)));
        if ($catalogue === null || $catalogue->firstBlock !== 0 || $catalogue->isEndMarker()) {
            return null;
        }
        if ($catalogue->lastBlock >= $this->totalBlocks($binary)) {
            return null;
        }

        return new Detection(
            platform: Platform::ZxSpectrum,
            system: System::OpusDos,
            format: ContainerFormat::Opd,
            // The catalogue closes with a record naming the size of the block space; when it
            // agrees with the image, the disk has identified itself as fully as it can.
            confidence: $this->hasMatchingEndMarker($binary) ? Confidence::Certain : Confidence::Probable,
        );
    }

    #[Override]
    public function parse(Binary $binary): OpusVolume
    {
        $sides = $this->sidesOf($binary);
        if ($sides === null || $this->detect($binary) === null) {
            throw InvalidContainerException::tooShort('OPD', self::SINGLE_SIDED_LENGTH, $binary->length);
        }

        $entries = $this->readCatalogue($binary);
        // The first record describes the catalogue itself and carries the disk title.
        $title = $entries === [] ? '' : rtrim(array_shift($entries)->name);

        $files = [];
        foreach ($entries as $entry) {
            $files[] = $this->readFile($binary, $entry);
        }

        return new OpusVolume(
            label: $title,
            files: $files,
            totalBlocks: $this->totalBlocks($binary),
            blockSize: self::BLOCK_SIZE,
            sides: $sides,
        );
    }

    /**
     * @return list<CatalogueEntry>
     */
    private function readCatalogue(Binary $binary): array
    {
        $first = $this->entryReader->read($binary->reader($this->offsetOf(0)));
        if ($first === null) {
            return [];
        }

        $reader = $binary->reader($this->offsetOf($first->firstBlock));
        $limit = min($first->blocks() * self::BLOCK_SIZE / CatalogueEntry::LENGTH, self::MAXIMUM_ENTRIES);

        $entries = [];
        for ($index = 0; $index < $limit; $index++) {
            $entry = $this->entryReader->read($reader);
            if ($entry === null || $entry->isEndMarker()) {
                break;
            }
            $entries[] = $entry;
        }

        return $entries;
    }

    private function readFile(Binary $binary, CatalogueEntry $entry): OpusFile
    {
        $size = $entry->size(self::BLOCK_SIZE);
        $data = $binary->sliceAt($this->offsetOf($entry->firstBlock), $size);

        return new OpusFile(
            entry: $entry,
            header: SpectrumFileHeader::read(Binary::fromString($data->bytes()), $size),
            firstBlock: $entry->firstBlock,
            blocks: $entry->blocks(),
            data: $data,
        );
    }

    private function hasMatchingEndMarker(Binary $binary): bool
    {
        $first = $this->entryReader->read($binary->reader($this->offsetOf(0)));
        if ($first === null) {
            return false;
        }

        $reader = $binary->reader($this->offsetOf($first->firstBlock));
        for ($index = 0; $index < self::MAXIMUM_ENTRIES; $index++) {
            $entry = $this->entryReader->read($reader);
            if ($entry === null) {
                return false;
            }
            if ($entry->isEndMarker()) {
                return $entry->firstBlock === $this->totalBlocks($binary);
            }
        }

        return false;
    }

    private function offsetOf(int $block): int
    {
        return ($block + self::SYSTEM_BLOCKS) * self::BLOCK_SIZE;
    }

    private function totalBlocks(Binary $binary): int
    {
        return intdiv($binary->length, self::BLOCK_SIZE) - self::SYSTEM_BLOCKS;
    }

    private function sidesOf(Binary $binary): ?int
    {
        return match ($binary->length) {
            self::SINGLE_SIDED_LENGTH => 1,
            self::DOUBLE_SIDED_LENGTH => 2,
            default => null,
        };
    }
}
