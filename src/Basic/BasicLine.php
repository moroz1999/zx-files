<?php

declare(strict_types=1);

namespace ZxFiles\Basic;

final readonly class BasicLine
{
    public function __construct(
        public int $number,
        public string $text,
    ) {
    }

    public function __toString(): string
    {
        return $this->number . $this->text;
    }
}
