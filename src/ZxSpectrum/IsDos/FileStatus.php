<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\IsDos;

/**
 * The status register of a catalogue entry. Each bit reads as "0 means the first, 1 means
 * the second": deleted/exists, file/directory, segmented/continuous.
 */
final readonly class FileStatus
{
    private const int EXISTS = 0;
    private const int READ_PROTECTED = 2;
    private const int WRITE_PROTECTED = 3;
    private const int HIDDEN = 4;
    private const int DIRECTORY = 5;
    private const int CONTINUOUS = 6;
    private const int DELETE_PROTECTED = 7;

    public function __construct(public int $value)
    {
    }

    public function exists(): bool
    {
        return $this->bit(self::EXISTS);
    }

    /**
     * A catalogue is always segmented. The system entries — device.sys and boot.sys — set
     * every bit at once, this one included, so the two are told apart by that.
     */
    public function isDirectory(): bool
    {
        return $this->bit(self::DIRECTORY) && !$this->bit(self::CONTINUOUS);
    }

    /** Every protection bit at once: the entries describing the system areas themselves. */
    public function isSystem(): bool
    {
        return $this->value === 0xFF;
    }

    /**
     * A continuous file occupies one run of blocks; a segmented one is described by a table
     * of runs, and directories are always segmented.
     */
    public function isContinuous(): bool
    {
        return $this->bit(self::CONTINUOUS);
    }

    public function isHidden(): bool
    {
        return $this->bit(self::HIDDEN);
    }

    public function isReadProtected(): bool
    {
        return $this->bit(self::READ_PROTECTED);
    }

    public function isWriteProtected(): bool
    {
        return $this->bit(self::WRITE_PROTECTED);
    }

    public function isDeleteProtected(): bool
    {
        return $this->bit(self::DELETE_PROTECTED);
    }

    private function bit(int $bit): bool
    {
        return ($this->value & 1 << $bit) !== 0;
    }
}
