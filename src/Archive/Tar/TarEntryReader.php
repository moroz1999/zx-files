<?php

declare(strict_types=1);

namespace ZxFiles\Archive\Tar;

use ZxFiles\Binary\Binary;

/**
 * Decodes the 512 byte tar header.
 *
 *   0   100  name
 *   100   8  mode, octal
 *   108   8  owner id, octal
 *   116   8  group id, octal
 *   124  12  size in bytes, octal
 *   136  12  modification time, octal
 *   148   8  header checksum, octal
 *   156   1  type flag
 *   157 100  link target
 *   257   6  magic "ustar", followed by two version bytes
 *   265  32  owner name
 *   297  32  group name
 *   345 155  path prefix, prepended to the name
 */
final readonly class TarEntryReader
{
    private const int NAME_OFFSET = 0;
    private const int NAME_LENGTH = 100;
    private const int MODE_OFFSET = 100;
    private const int USER_ID_OFFSET = 108;
    private const int GROUP_ID_OFFSET = 116;
    private const int SIZE_OFFSET = 124;
    private const int MODIFIED_OFFSET = 136;
    private const int CHECKSUM_OFFSET = 148;
    private const int CHECKSUM_LENGTH = 8;
    private const int TYPE_OFFSET = 156;
    private const int MAGIC_OFFSET = 257;
    private const int USER_NAME_OFFSET = 265;
    private const int GROUP_NAME_OFFSET = 297;
    private const int PREFIX_OFFSET = 345;
    private const int PREFIX_LENGTH = 155;
    private const int NUMERIC_LENGTH = 12;
    private const int SHORT_NUMERIC_LENGTH = 8;
    private const string MAGIC = 'ustar';

    public function read(Binary $binary, int $offset): ?TarEntry
    {
        if ($offset + TarEntry::HEADER_LENGTH > $binary->length) {
            return null;
        }

        $header = Binary::fromString($binary->slice($offset, TarEntry::HEADER_LENGTH));
        if ($this->isEmpty($header)) {
            // Two of these mark the end of the archive.
            return null;
        }

        $name = $this->text($header, self::NAME_OFFSET, self::NAME_LENGTH);
        $prefix = $this->text($header, self::PREFIX_OFFSET, self::PREFIX_LENGTH);

        return new TarEntry(
            path: $prefix === '' ? $name : $prefix . '/' . $name,
            type: TarEntryType::tryFrom($header->slice(self::TYPE_OFFSET, 1)) ?? TarEntryType::RegularFile,
            size: $this->octal($header, self::SIZE_OFFSET, self::NUMERIC_LENGTH),
            mode: $this->octal($header, self::MODE_OFFSET, self::SHORT_NUMERIC_LENGTH),
            userId: $this->octal($header, self::USER_ID_OFFSET, self::SHORT_NUMERIC_LENGTH),
            groupId: $this->octal($header, self::GROUP_ID_OFFSET, self::SHORT_NUMERIC_LENGTH),
            userName: $this->text($header, self::USER_NAME_OFFSET, 32),
            groupName: $this->text($header, self::GROUP_NAME_OFFSET, 32),
            modifiedAt: $this->octal($header, self::MODIFIED_OFFSET, self::NUMERIC_LENGTH),
            dataOffset: $offset + TarEntry::HEADER_LENGTH,
            isChecksumValid: $this->verifyChecksum($header),
            hasUstarMagic: str_starts_with($header->slice(self::MAGIC_OFFSET, 6), self::MAGIC),
        );
    }

    /**
     * The checksum is the sum of every header byte, with its own field read as spaces.
     */
    private function verifyChecksum(Binary $header): bool
    {
        $stored = $this->octal($header, self::CHECKSUM_OFFSET, self::CHECKSUM_LENGTH);
        $sum = 0;
        for ($index = 0; $index < TarEntry::HEADER_LENGTH; $index++) {
            $inChecksumField = $index >= self::CHECKSUM_OFFSET
                && $index < self::CHECKSUM_OFFSET + self::CHECKSUM_LENGTH;
            $sum += $inChecksumField ? 0x20 : $header->byteAt($index);
        }

        return $sum === $stored;
    }

    private function isEmpty(Binary $header): bool
    {
        return trim($header->bytes, "\x00") === '';
    }

    /**
     * Numeric fields are octal digits in ASCII. GNU tar switches to big-endian base 256 for
     * values that do not fit, marking it with the high bit of the first byte.
     */
    private function octal(Binary $header, int $offset, int $length): int
    {
        if (($header->byteAt($offset) & 0x80) !== 0) {
            $value = $header->byteAt($offset) & 0x7F;
            for ($index = 1; $index < $length; $index++) {
                $value = $value << 8 | $header->byteAt($offset + $index);
            }

            return $value;
        }

        $field = trim($header->slice($offset, $length), " \x00");
        // A damaged or foreign header can hold anything; only real octal digits are read.
        if (preg_match('/^[0-7]+/', $field, $digits) !== 1) {
            return 0;
        }

        return (int)octdec($digits[0]);
    }

    private function text(Binary $header, int $offset, int $length): string
    {
        return rtrim($header->slice($offset, $length), " \x00");
    }
}
