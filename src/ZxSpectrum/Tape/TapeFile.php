<?php

declare(strict_types=1);

namespace ZxFiles\ZxSpectrum\Tape;

use ZxFiles\ZxSpectrum\SpectrumFileType;
use Override;
use ZxFiles\Binary\ByteSource;
use ZxFiles\File;

final readonly class TapeFile implements File
{
    public string $extension;
    public string $fullName;
    public bool $isDeleted;

    public function __construct(
        public string $name,
        public ?SpectrumFileType $type,
        public int $size,
        public ?int $autoStartLine,
        public ?int $variableAreaStart,
        public ?int $startAddress,
        private ByteSource $data,
    ) {
        $this->extension = $type?->extension() ?? '';
        $this->fullName = $this->extension === '' ? $name : $name . '.' . $this->extension;
        // A tape has no catalogue, so nothing on it can be marked as deleted.
        $this->isDeleted = false;
    }

    public static function fromHeader(TapeHeader $header, int $size, ByteSource $data): self
    {
        return new self(
            name: $header->name,
            type: $header->type,
            size: $size,
            autoStartLine: $header->autoStartLine,
            variableAreaStart: $header->variableAreaStart,
            startAddress: $header->startAddress,
            data: $data,
        );
    }

    public static function headerless(string $name, ByteSource $data): self
    {
        return new self(
            name: $name,
            type: null,
            size: $data->length,
            autoStartLine: null,
            variableAreaStart: null,
            startAddress: null,
            data: $data,
        );
    }

    #[Override]
    public function contents(): string
    {
        return $this->data->bytes();
    }

    #[Override]
    public function isTruncated(): bool
    {
        return $this->data->isTruncated();
    }
}
