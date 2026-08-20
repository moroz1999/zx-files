<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\Plus3Dos;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\Detection\Confidence;
use ZxFiles\Platform;
use ZxFiles\System;
use ZxFiles\ZxSpectrum\Plus3Dos\DiskFormat;
use ZxFiles\ZxSpectrum\Plus3Dos\DskParser;

/**
 * A DSK image is only a box of tracks and sectors: the file system inside may be +3DOS or
 * the Amstrad CPC formats it descends from. There is no CPC sample in the archive, so the
 * image is built here — which also pins down how a disk without a specification block is
 * recognised, by its physical sector numbering alone.
 */
#[CoversClass(DskParser::class)]
#[CoversClass(DiskFormat::class)]
final class CpcDiskTest extends TestCase
{
    private const int SECTOR_SIZE = 512;
    private const int SECTORS_PER_TRACK = 9;
    private const int TRACKS = 40;

    public function testCpcDataDiskIsRecognisedByItsSectorNumbering(): void
    {
        $binary = Binary::fromString($this->buildCpcDataImage());

        $detection = (new DskParser())->detect($binary);

        self::assertNotNull($detection);
        self::assertSame(Platform::AmstradCpc, $detection->platform);
        self::assertSame(System::Amsdos, $detection->system);
        self::assertSame(ContainerFormat::Dsk, $detection->format);
        // Nothing on the disk says who formatted it, only which format it is.
        self::assertSame(Confidence::Probable, $detection->confidence);
    }

    public function testFilesOfACpcDataDiskAreRead(): void
    {
        $volume = (new DskParser())->parse(Binary::fromString($this->buildCpcDataImage()));

        self::assertSame(DiskFormat::CpcData, $volume->diskFormat);
        self::assertSame(0, $volume->specification->reservedTracks);
        self::assertSame(1024, $volume->specification->blockSize);

        self::assertCount(1, $volume->files());
        $file = $volume->files()[0];
        self::assertSame('TEST.BIN', $file->fullName);
        self::assertSame(256, $file->size);
        self::assertSame(str_repeat("\x5A", 256), $file->contents());
        // An AMSDOS header is not a +3DOS header, and +3DOS treats such a file as headerless.
        self::assertNull($file->header);
        self::assertSame($file->contents(), $file->payload());
    }

    /**
     * CPC DATA: 40 tracks, 9 sectors of 512 bytes numbered from 0xC1, no reserved tracks,
     * 1 KB blocks, two directory blocks.
     */
    private function buildCpcDataImage(): string
    {
        $sectors = array_fill(0, self::TRACKS * self::SECTORS_PER_TRACK, str_repeat("\xE5", self::SECTOR_SIZE));

        // Directory occupies blocks 0 and 1, which are the first four sectors of track 0.
        $entry = "\x00" . 'TEST    ' . 'BIN' . "\x00\x00\x00" . chr(2);
        $entry .= chr(2) . str_repeat("\x00", 15);
        $sectors[0] = str_pad($entry, self::SECTOR_SIZE, "\xE5");

        // Block 2 is the fifth and sixth sector; the file's two records live at its start.
        $sectors[4] = str_pad(str_repeat("\x5A", 256), self::SECTOR_SIZE, "\x00");

        $trackSize = 256 + self::SECTORS_PER_TRACK * self::SECTOR_SIZE;
        $image = str_pad("MV - CPCEMU Disk-File\r\nDisk-Info\r\n", 0x22, "\x00");
        $image = str_pad($image . 'zx-files tests', 0x30, "\x00");
        $image .= chr(self::TRACKS) . chr(1) . pack('v', $trackSize);
        $image = str_pad($image, 256, "\x00");

        for ($track = 0; $track < self::TRACKS; $track++) {
            $info = str_pad("Track-Info\r\n", 0x10, "\x00");
            $info .= chr($track) . "\x00\x00\x00";
            $info .= "\x02" . chr(self::SECTORS_PER_TRACK) . "\x4E\xE5";
            for ($sector = 0; $sector < self::SECTORS_PER_TRACK; $sector++) {
                $info .= chr($track) . "\x00" . chr(0xC1 + $sector) . "\x02\x00\x00\x00\x00";
            }
            $image .= str_pad($info, 256, "\x00");

            for ($sector = 0; $sector < self::SECTORS_PER_TRACK; $sector++) {
                $image .= $sectors[$track * self::SECTORS_PER_TRACK + $sector];
            }
        }

        return $image;
    }
}
