<?php

declare(strict_types=1);

use ZxFiles\ContainerReader;
use ZxFiles\Disk\Disk;

require __DIR__ . '/../vendor/autoload.php';

$source = $argv[1] ?? __DIR__ . '/../samples/AIRWOLF1.TAP';
$target = __DIR__ . '/extracted';
if (!is_dir($target)) {
    mkdir($target);
}

$container = (new ContainerReader())->readFile($source);

printf("%s: %s, %d file(s)\n", basename($source), $container instanceof Disk ? 'disk' : 'tape', count($container->files));
foreach ($container->files as $file) {
    printf("  %-14s %7d bytes\n", $file->fullName(), $file->dataLength);
    file_put_contents($target . '/' . $file->fullName(), $file->contents());
}
