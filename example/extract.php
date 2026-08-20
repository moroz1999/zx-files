<?php

declare(strict_types=1);

use ZxFiles\Detection\ContainerReader;
use ZxFiles\Directory;
use ZxFiles\File;

require __DIR__ . '/../vendor/autoload.php';

$source = $argv[1] ?? __DIR__ . '/../samples/AIRWOLF1.TAP';
$target = __DIR__ . '/extracted';
if (!is_dir($target)) {
    mkdir($target);
}

$detected = (new ContainerReader())->readFile($source);

printf(
    "%s\n  %s (%s)\n  %s%d file(s)\n",
    basename($source),
    $detected->describe(),
    $detected->confidence->name,
    $detected->label() === '' ? '' : $detected->label() . ', ',
    count($detected->files()),
);

$walk = static function (Directory $directory, string $indent) use (&$walk, $target): void {
    foreach ($directory->files as $file) {
        printf("%s%-14s %7d bytes%s\n", $indent, $file->fullName, $file->size, $file->isDeleted ? ' (deleted)' : '');
        file_put_contents($target . '/' . $file->fullName, $file->contents());
    }
    foreach ($directory->directories as $child) {
        printf("%s%s/\n", $indent, $child->name);
        $walk($child, $indent . '  ');
    }
};
$walk($detected->root(), '  ');
