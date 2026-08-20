<?php

declare(strict_types=1);

namespace ZxFiles\Archive\Tar;

use Override;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Detection\Confidence;
use ZxFiles\Detection\Detection;
use ZxFiles\DirectoryBuilder;
use ZxFiles\Exception\InvalidContainerException;
use ZxFiles\File;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * POSIX ustar archive: a header block per entry, each followed by its data padded to whole
 * 512 byte blocks, the whole thing ended by two empty blocks.
 *
 * A tar belongs to no particular computer — it is how a directory tree is shipped, and on
 * the Spectrum side that is how esxDOS software is distributed. What lives inside belongs to
 * whichever system wrote it, so the archive itself claims no platform of its own.
 */
final readonly class TarParser implements ContainerParser
{
    public ContainerFormat $format;

    public function __construct(
        private TarEntryReader $entryReader = new TarEntryReader(),
        private DirectoryBuilder $directoryBuilder = new DirectoryBuilder(),
    ) {
        $this->format = ContainerFormat::Tar;
    }

    #[Override]
    public function detect(Binary $binary): ?Detection
    {
        if ($binary->length < TarEntry::HEADER_LENGTH) {
            return null;
        }

        $entry = $this->entryReader->read($binary, 0);
        if ($entry === null || !$entry->isChecksumValid || $entry->path === '') {
            return null;
        }

        return new Detection(
            platform: Platform::Generic,
            system: System::None,
            format: ContainerFormat::Tar,
            // The magic identifies the flavour; the checksum alone proves it is a tar at all.
            confidence: $entry->hasUstarMagic ? Confidence::Certain : Confidence::Probable,
        );
    }

    #[Override]
    public function parse(Binary $binary): TarArchive
    {
        if ($this->detect($binary) === null) {
            throw InvalidContainerException::signatureMismatch('TAR', 'ustar');
        }

        /** @var list<array{path: string, file: File}> $entries */
        $entries = [];
        $directories = [];
        $files = [];
        $offset = 0;
        $longName = null;

        while ($offset + TarEntry::HEADER_LENGTH <= $binary->length) {
            $entry = $this->entryReader->read($binary, $offset);
            if ($entry === null) {
                break;
            }

            $path = $longName ?? $entry->path;
            $longName = null;

            if ($entry->type === TarEntryType::GnuLongName) {
                // The name of the next entry does not fit a header, so it is stored as data.
                $longName = rtrim($binary->slice($entry->dataOffset, $entry->size), "\x00");
            } elseif ($entry->type === TarEntryType::Directory) {
                $directories[] = $path;
            } elseif ($entry->type->isFile()) {
                $file = TarFile::fromEntry($entry, $binary->sliceAt($entry->dataOffset, $entry->size));
                $files[] = $file;
                $entries[] = ['path' => $path, 'file' => $file];
            }

            $offset = $entry->dataOffset + $entry->paddedSize();
        }

        return new TarArchive(
            label: '',
            files: $files,
            root: $this->directoryBuilder->build($entries, $directories),
        );
    }
}
