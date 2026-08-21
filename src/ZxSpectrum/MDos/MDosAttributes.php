<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\MDos;

/**
 * The attribute byte of a catalogue record: one bit each, in the order HSPARWED, with hidden
 * in bit 7. The last four are permissions rather than states, and a file saved by MDOS
 * carries all of them.
 */
final readonly class MDosAttributes
{
    private const int HIDDEN = 0x80;
    private const int SYSTEM = 0x40;
    private const int PROTECTED = 0x20;
    private const int ARCHIVED = 0x10;
    private const int READABLE = 0x08;
    private const int WRITABLE = 0x04;
    private const int ERASABLE = 0x02;
    private const int DELETABLE = 0x01;

    public bool $isHidden;
    public bool $isSystem;
    public bool $isProtected;
    public bool $isArchived;
    public bool $isReadable;
    public bool $isWritable;
    public bool $isErasable;
    public bool $isDeletable;

    public function __construct(public int $bits)
    {
        $this->isHidden = ($bits & self::HIDDEN) !== 0;
        $this->isSystem = ($bits & self::SYSTEM) !== 0;
        $this->isProtected = ($bits & self::PROTECTED) !== 0;
        $this->isArchived = ($bits & self::ARCHIVED) !== 0;
        $this->isReadable = ($bits & self::READABLE) !== 0;
        $this->isWritable = ($bits & self::WRITABLE) !== 0;
        $this->isErasable = ($bits & self::ERASABLE) !== 0;
        $this->isDeletable = ($bits & self::DELETABLE) !== 0;
    }
}
