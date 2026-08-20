<?php

declare(strict_types=1);

namespace ZxFiles\Binary;

use ZxFiles\Exception\UnreadableFileException;

/**
 * Immutable container binary. Every read outside the stored bytes yields a neutral value
 * instead of an error, which is what lets the parsers walk truncated and damaged files.
 */
final readonly class Binary
{
    public int $length;

    private function __construct(public string $bytes)
    {
        $this->length = strlen($bytes);
    }

    public static function fromString(string $bytes): self
    {
        return new self($bytes);
    }

    public static function fromFile(string $path): self
    {
        $bytes = @file_get_contents($path);
        if ($bytes === false) {
            throw UnreadableFileException::forPath($path);
        }

        return new self($bytes);
    }

    public function byteAt(int $offset): int
    {
        if ($offset < 0 || $offset >= $this->length) {
            return 0;
        }

        return ord($this->bytes[$offset]);
    }

    public function slice(int $offset, ?int $length = null): string
    {
        if ($offset < 0) {
            $offset = 0;
        }
        if ($length === null) {
            return substr($this->bytes, $offset);
        }
        if ($length <= 0) {
            return '';
        }

        return substr($this->bytes, $offset, $length);
    }

    public function reader(int $offset = 0): BinaryReader
    {
        return new BinaryReader($this, $offset);
    }

    public function sliceAt(int $offset, int $length): BinarySlice
    {
        return new BinarySlice($this, $offset, $length);
    }
}
