<?php

declare(strict_types=1);

use ZxFiles\Detection\ContainerReader;
use ZxFiles\Text\Charset;
use ZxFiles\Text\TextDecoder;

require __DIR__ . '/../vendor/autoload.php';

$source = $argv[1] ?? __DIR__ . '/../samples/VOZRAZH0.udi';
$pattern = $argv[2] ?? '.txt';

$detected = (new ContainerReader())->readFile($source);
$decoder = new TextDecoder();

printf("%s — %s\n\n", basename($source), $detected->describe());

foreach ($detected->files() as $file) {
    if (!str_contains($file->fullName, $pattern)) {
        continue;
    }

    // Names are stored as recorded; IS-DOS wrote them in CP866.
    printf("--- %s (%d bytes) ---\n%s\n\n", $decoder->toUtf8($file->fullName, Charset::Cp866), $file->size,
        $decoder->toText($file->contents(), Charset::Cp866));
}
