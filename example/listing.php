<?php

declare(strict_types=1);

use ZxFiles\Basic\BasicProgramParser;
use ZxFiles\ContainerReader;

require __DIR__ . '/../vendor/autoload.php';

$source = $argv[1] ?? __DIR__ . '/../samples/AIRWOLF1.TAP';
$container = (new ContainerReader())->readFile($source);
$parser = new BasicProgramParser();

foreach ($container->files as $file) {
    if (!str_ends_with($file->fullName(), '.B')) {
        continue;
    }

    printf("--- %s ---\n%s", $file->fullName(), $parser->parse($file->contents())->toText());
}
