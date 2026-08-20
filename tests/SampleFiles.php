<?php

declare(strict_types=1);

namespace ZxFiles\Tests;

use ZxFiles\Binary\Binary;

/**
 * Access to the real container files the parsers are verified against.
 */
final readonly class SampleFiles
{
    public static function path(string $name): string
    {
        return __DIR__ . '/../samples/' . $name;
    }

    public static function binary(string $name): Binary
    {
        return Binary::fromFile(self::path($name));
    }
}
