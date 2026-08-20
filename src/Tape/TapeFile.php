<?php

declare(strict_types=1);

namespace ZxFiles\Tape;

use ZxFiles\Binary\BinarySlice;

final readonly class TapeFile
{
    public function __construct(
        public string $name,
        public ?TapeFileType $type,
        public int $dataLength,
        public ?int $autoStartLine,
        public ?int $variableAreaStart,
        public ?int $startAddress,
        private BinarySlice $data,
    ) {
    }

    public static function fromHeader(TapeHeader $header, int $dataLength, BinarySlice $data): self
    {
        return new self(
            name: $header->name,
            type: $header->type,
            dataLength: $dataLength,
            autoStartLine: $header->autoStartLine,
            variableAreaStart: $header->variableAreaStart,
            startAddress: $header->startAddress,
            data: $data,
        );
    }

    public static function headerless(string $name, BinarySlice $data): self
    {
        return new self(
            name: $name,
            type: null,
            dataLength: $data->length,
            autoStartLine: null,
            variableAreaStart: null,
            startAddress: null,
            data: $data,
        );
    }

    public function extension(): string
    {
        return $this->type?->extension() ?? '';
    }

    public function fullName(): string
    {
        $extension = $this->extension();

        return $extension === '' ? $this->name : $this->name . '.' . $extension;
    }

    public function contents(): string
    {
        return $this->data->bytes();
    }

    public function isTruncated(): bool
    {
        return $this->data->isTruncated();
    }
}
