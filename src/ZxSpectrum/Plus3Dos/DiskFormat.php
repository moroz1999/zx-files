<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Plus3Dos;

use ZxFiles\Platform;
use ZxFiles\System;

/**
 * The Amstrad disk formats that share one CP/M derived file system.
 *
 * Geometry is nearly the same across the family — 9 sectors of 512 bytes per track — but the
 * reserved tracks and the physical sector numbering differ, which is exactly how one is told
 * from another. +3DOS itself reads all of these, so this parser does too; the file system is
 * identical, only the metadata inside the files differs (see Plus3DosHeader).
 */
enum DiskFormat
{
    case Plus3;
    case Pcw720;
    case CpcSystem;
    case CpcData;

    /** Sector id the format numbers its tracks from. */
    public function firstSectorId(): int
    {
        return match ($this) {
            self::Plus3, self::Pcw720 => 0x01,
            self::CpcSystem => 0x41,
            self::CpcData => 0xC1,
        };
    }

    public static function forFirstSectorId(int $sectorId): ?self
    {
        return match ($sectorId) {
            0x01 => self::Plus3,
            0x41 => self::CpcSystem,
            0xC1 => self::CpcData,
            default => null,
        };
    }

    public function specification(): DiskSpecification
    {
        return match ($this) {
            self::Plus3 => new DiskSpecification(
                diskType: DiskSpecification::TYPE_PLUS3_180K,
                sides: 1,
                tracksPerSide: 40,
                sectorsPerTrack: 9,
                sectorSize: 512,
                reservedTracks: 1,
                blockSize: 1024,
                directoryBlocks: 2,
            ),
            self::Pcw720 => new DiskSpecification(
                diskType: DiskSpecification::TYPE_PCW_720K,
                sides: 2,
                tracksPerSide: 80,
                sectorsPerTrack: 9,
                sectorSize: 512,
                reservedTracks: 1,
                blockSize: 2048,
                directoryBlocks: 4,
            ),
            self::CpcSystem => new DiskSpecification(
                diskType: DiskSpecification::TYPE_CPC_SYSTEM,
                sides: 1,
                tracksPerSide: 40,
                sectorsPerTrack: 9,
                sectorSize: 512,
                reservedTracks: 2,
                blockSize: 1024,
                directoryBlocks: 2,
            ),
            self::CpcData => new DiskSpecification(
                diskType: DiskSpecification::TYPE_CPC_DATA,
                sides: 1,
                tracksPerSide: 40,
                sectorsPerTrack: 9,
                sectorSize: 512,
                reservedTracks: 0,
                blockSize: 1024,
                directoryBlocks: 2,
            ),
        };
    }

    public function platform(): Platform
    {
        return match ($this) {
            self::Plus3, self::Pcw720 => Platform::ZxSpectrum,
            self::CpcSystem, self::CpcData => Platform::AmstradCpc,
        };
    }

    public function system(): System
    {
        return match ($this) {
            self::Plus3, self::Pcw720 => System::Plus3Dos,
            self::CpcSystem, self::CpcData => System::Amsdos,
        };
    }

    public static function forDiskType(int $diskType): ?self
    {
        return match ($diskType) {
            DiskSpecification::TYPE_PLUS3_180K => self::Plus3,
            DiskSpecification::TYPE_CPC_SYSTEM => self::CpcSystem,
            DiskSpecification::TYPE_CPC_DATA => self::CpcData,
            DiskSpecification::TYPE_PCW_720K => self::Pcw720,
            default => null,
        };
    }
}
