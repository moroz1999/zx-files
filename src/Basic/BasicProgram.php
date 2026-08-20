<?php

declare(strict_types=1);

namespace ZxFiles\Basic;

final readonly class BasicProgram
{
    /**
     * @param list<BasicLine> $lines
     */
    public function __construct(public array $lines)
    {
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function line(int $number): ?BasicLine
    {
        foreach ($this->lines as $line) {
            if ($line->number === $number) {
                return $line;
            }
        }

        return null;
    }

    public function firstLine(): ?BasicLine
    {
        return array_first($this->lines);
    }

    public function toText(): string
    {
        $rows = array_map(
            static fn(BasicLine $line): string => '  ' . $line->number . $line->text,
            $this->lines,
        );

        return implode("\n", $rows) . ($rows === [] ? '' : "\n");
    }

    public function toHtml(): string
    {
        $rows = array_map(
            static fn(BasicLine $line): string
                => '&nbsp;&nbsp;' . $line->number . htmlspecialchars($line->text, ENT_QUOTES | ENT_SUBSTITUTE),
            $this->lines,
        );

        return implode('<br />', $rows);
    }
}
