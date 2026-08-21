<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\GDos;

use ZxFiles\Binary\Binary;
use ZxFiles\Mgt\MgtFileInfo;

/**
 * What a GDOS record says about its file. The length depends on the type: a BASIC, array,
 * CODE or SCREEN$ file declares it in the nine byte header the catalogue repeats, a 48K
 * snapshot is always the whole of the ZX Spectrum RAM, OPENTYPE counts across three bytes
 * because it exists for files past 64K, and SPECIAL declares nothing at all.
 */
final readonly class GDosFileInfo implements MgtFileInfo
{
    /** The nine byte file header sits one byte into the metadata, not at its start. */
    private const int HEADER_OFFSET = 1;
    /** A 48K snapshot is always the whole of the ZX Spectrum RAM. */
    private const int SNAPSHOT_48K_LENGTH = 49152;
    /** OPENTYPE counts its length across three bytes: a megabyte counter and a word. */
    private const int OPEN_TYPE_MEGABYTE_OFFSET = 0;
    private const int OPEN_TYPE_LENGTH_OFFSET = 2;

    public string $label;
    public ?int $declaredLength;
    public int $headerLength;

    public function __construct(
        public GDosFileType $type,
        public ?GDosFileHeader $header,
        ?int $declaredLength,
    ) {
        $this->label = $type->label();
        $this->declaredLength = $declaredLength;
        $this->headerLength = $header === null ? 0 : GDosFileHeader::LENGTH;
    }

    /** @param Binary $metadata bytes 210 to 255 of the record */
    public static function read(GDosFileType $type, Binary $metadata): self
    {
        $hasHeader = $type->hasSpectrumHeader();
        $header = $hasHeader ? GDosFileHeader::read($metadata, self::HEADER_OFFSET) : null;

        return new self(
            type: $type,
            header: $header,
            declaredLength: match ($type) {
                GDosFileType::Snapshot48K => self::SNAPSHOT_48K_LENGTH,
                GDosFileType::OpenType => self::openTypeLength($metadata),
                default => $header?->storedLength(),
            },
        );
    }

    private static function openTypeLength(Binary $metadata): int
    {
        return $metadata->byteAt(self::OPEN_TYPE_MEGABYTE_OFFSET) * 0x10000
            + $metadata->reader(self::OPEN_TYPE_LENGTH_OFFSET)->readWord();
    }
}
