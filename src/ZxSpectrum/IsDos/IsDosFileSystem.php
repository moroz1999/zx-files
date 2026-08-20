<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

use ZxFiles\Binary\Binary;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileSystem\FileSystemParser;
use ZxFiles\Media\SectorImage;
use ZxFiles\System;
use ZxFiles\Text\Charset;
use ZxFiles\Text\TextDecoder;

/**
 * The IS-DOS file system, as found on 640K and 800K disks.
 *
 * Everything is addressed in 256 byte blocks. Block 0 describes the device, block 1 holds
 * the allocation bitmap, and the boot block points at the first block of the main catalogue.
 * A catalogue is a run of 32 byte descriptors whose first entry describes the catalogue
 * itself. Files are either continuous, and then their descriptor points straight at the
 * first block, or segmented, and then it points at a table of runs.
 */
final readonly class IsDosFileSystem implements FileSystemParser
{
    /** IS-DOS allows six levels; the limit also stops a damaged catalogue from looping. */
    private const int MAXIMUM_DEPTH = 6;
    private const int MAXIMUM_ENTRIES = 128;

    public function __construct(
        private CatalogueEntryReader $entryReader = new CatalogueEntryReader(),
        private TextDecoder $decoder = new TextDecoder(),
    ) {
    }

    public function system(): System
    {
        return System::IsDos;
    }

    public function detect(SectorImage $image): bool
    {
        return $this->readBoot($image)?->isPlausible() === true;
    }

    public function parse(SectorImage $image): IsDosVolume
    {
        $boot = $this->readBoot($image);
        if ($boot === null) {
            throw IsDosException::notAnIsDosDevice();
        }

        $device = new BlockDevice($image, $boot);
        $files = [];
        // The boot block points straight at the first block of the main catalogue; every
        // other catalogue is reached through the segment table its parent entry names.
        $root = $this->readCatalogue($device, $device->readBinary($boot->catalogueBlock, 1), '', 0, $files);

        return new IsDosVolume(
            label: $boot->deviceName,
            displayLabel: $this->decoder->toUtf8($boot->deviceName, Charset::Cp866),
            files: $files,
            root: $root,
            boot: $boot,
        );
    }

    private function readBoot(SectorImage $image): ?BootSector
    {
        $firstSector = $image->sector(0, 0, $image->sectorIds(0, 0)[0] ?? 0);
        if ($firstSector === null) {
            return null;
        }

        return BootSector::read(Binary::fromString($firstSector->bytes()));
    }

    /**
     * @param list<IsDosFile> $files collects every file found, in catalogue order
     */
    private function readCatalogue(
        BlockDevice $device,
        Binary $firstBlock,
        string $path,
        int $depth,
        array &$files,
    ): Directory {
        $name = $path === '' ? '' : basename(str_replace('\\', '/', $path));
        if ($depth > self::MAXIMUM_DEPTH) {
            return new Directory(name: $name, path: $path);
        }

        $reader = $this->wholeCatalogue($device, $firstBlock)->reader();
        $ownFiles = [];
        $directories = [];

        for ($index = 0; $index < self::MAXIMUM_ENTRIES; $index++) {
            $entry = $this->entryReader->read($reader);
            if ($entry === null) {
                break;
            }
            // The first descriptor of a catalogue describes the catalogue itself.
            if ($index === 0 || $entry->status->value === 0 || !$entry->status->exists()) {
                continue;
            }

            $childPath = $path === '' ? $entry->fullName() : $path . '/' . $entry->fullName();
            if ($entry->status->isDirectory()) {
                $directories[] = $this->readCatalogue(
                    $device,
                    // A directory entry names the segment table of its catalogue.
                    Binary::fromString($this->readSegments($device, $entry->block)),
                    $childPath,
                    $depth + 1,
                    $files,
                );
                continue;
            }

            $file = $this->readFile($device, $entry, $childPath);
            $ownFiles[] = $file;
            $files[] = $file;
        }

        return new Directory(name: $name, files: $ownFiles, directories: $directories, path: $path);
    }

    /**
     * Reads the rest of a catalogue. Its own descriptor says how long it is and where its
     * segment table lives, so a catalogue spread over the disk is followed run by run.
     */
    private function wholeCatalogue(BlockDevice $device, Binary $firstBlock): Binary
    {
        $descriptor = DirectoryDescriptor::read($firstBlock);
        if ($descriptor === null) {
            return $firstBlock;
        }

        $segments = $this->readSegments($device, $descriptor->segmentTableBlock);
        if (strlen($segments) >= $descriptor->size && $descriptor->size > 0) {
            return Binary::fromString(substr($segments, 0, $descriptor->size));
        }

        // No usable segment table: fall back to a contiguous catalogue.
        $blocks = max(1, (int)ceil($descriptor->size / BootSector::BLOCK_SIZE));

        return $device->readBinary($descriptor->firstBlock, $blocks);
    }

    private function readSegments(BlockDevice $device, int $tableBlock): string
    {
        $bytes = '';
        foreach (SegmentTable::read($device->readBinary($tableBlock))->segments as $segment) {
            $bytes .= $device->read($segment['block'], $segment['blocks']);
        }

        return $bytes;
    }

    private function readFile(BlockDevice $device, CatalogueEntry $entry, string $path): IsDosFile
    {
        return new IsDosFile(
            entry: $entry,
            path: $path,
            displayName: $this->decoder->toUtf8($entry->fullName(), Charset::Cp866),
            displayPath: $this->decoder->toUtf8($path, Charset::Cp866),
            loadAddress: $entry->loadAddress,
            isSegmented: !$entry->status->isContinuous(),
            isHidden: $entry->status->isHidden(),
            date: $entry->date,
            time: $entry->time,
            data: new IsDosFileData($device, $entry),
        );
    }
}
