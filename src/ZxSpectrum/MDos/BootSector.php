<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

use ZxFiles\Binary\Binary;

/**
 * Sector 0 of an MDOS disk. Most of it is free for whatever the owner wants to put there —
 * boot code, a message, even a PC boot sector — and only a small block near the end is the
 * system's:
 *
 *   177      format flags: bit 3 double step on a 40 track drive, bit 4 double sided
 *   178      tracks on one side
 *   179      sectors on one track
 *   180      zero
 *   181-183  the same three bytes again
 *   192-201  disk name, ten characters
 *   202-203  a random number, so two disks of the same name can be told apart
 *   204-207  the text "SDOS", by which MDOS knows its own disk
 */
final readonly class BootSector
{
    public const string MARKER = 'SDOS';
    /** More than 82 tracks of 10 sectors will not fit the FAT, and no drive wrote them. */
    public const int MAX_TRACKS = 82;
    public const int MAX_SECTORS_PER_TRACK = 10;

    private const int FLAGS_OFFSET = 177;
    private const int TRACKS_OFFSET = 178;
    private const int SECTORS_OFFSET = 179;
    private const int LABEL_OFFSET = 192;
    private const int LABEL_LENGTH = 10;
    private const int ID_OFFSET = 202;
    private const int MARKER_OFFSET = 204;
    private const int DOUBLE_STEP_FLAG = 0x08;
    private const int DOUBLE_SIDED_FLAG = 0x10;

    public function __construct(
        public bool $isSigned,
        /** All ten bytes as recorded, padding included. */
        public string $label,
        public int $id,
        public int $tracks,
        public int $sides,
        public int $sectorsPerTrack,
        public bool $isDoubleStep,
    ) {
    }

    public static function read(Binary $sector): self
    {
        $flags = $sector->byteAt(self::FLAGS_OFFSET);
        $reader = $sector->reader(self::ID_OFFSET);

        return new self(
            isSigned: $sector->slice(self::MARKER_OFFSET, strlen(self::MARKER)) === self::MARKER,
            label: $sector->slice(self::LABEL_OFFSET, self::LABEL_LENGTH),
            id: $reader->readWord(),
            tracks: $sector->byteAt(self::TRACKS_OFFSET),
            sides: ($flags & self::DOUBLE_SIDED_FLAG) !== 0 ? 2 : 1,
            sectorsPerTrack: $sector->byteAt(self::SECTORS_OFFSET),
            isDoubleStep: ($flags & self::DOUBLE_STEP_FLAG) !== 0,
        );
    }

    /**
     * A geometry MDOS could have formatted, and one whose sectors the FAT can still count.
     * The disk declares it and nothing else does, so it has to be worth trusting.
     */
    public function isPlausible(): bool
    {
        $isShaped = $this->tracks >= 1
            && $this->tracks <= self::MAX_TRACKS
            && $this->sectorsPerTrack >= 1
            && $this->sectorsPerTrack <= self::MAX_SECTORS_PER_TRACK;
        if (!$isShaped) {
            return false;
        }

        $sectors = $this->tracks * $this->sides * $this->sectorsPerTrack;

        return $sectors > MDosGeometry::SYSTEM_SECTORS && $sectors <= MDosGeometry::MAX_SECTORS;
    }
}
