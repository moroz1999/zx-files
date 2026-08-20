# PHP-based ZX Spectrum file parsers

Reads ZX Spectrum container files and extracts the files stored inside them, together with
their metadata. Requires **PHP 8.5**.

## Disk images:
* TRD
* SCL

## Tape images:
* TAP
* TZX

Plus a decoder for tokenized ZX Spectrum BASIC listings.

## Usage

```php
use ZxFiles\Binary\Binary;
use ZxFiles\Disk\TrdParser;

$disk = (new TrdParser())->parse(Binary::fromFile('demo.trd'));

echo $disk->label, ' ', $disk->freeSectors, " free sectors\n";
foreach ($disk->files as $file) {
    echo $file->fullName(), ' ', $file->dataLength, "\n";
    file_put_contents($file->fullName(), $file->contents());
}
```

Tapes work the same way through `TapParser` or `TzxParser`. When the format is not known up
front, let the library pick the parser:

```php
use ZxFiles\ContainerReader;

$container = (new ContainerReader())->readFile('game.tzx');
foreach ($container->files as $file) {
    echo $file->fullName(), "\n";
}
```

BASIC loaders can be listed:

```php
use ZxFiles\Basic\BasicProgramParser;

echo (new BasicProgramParser())->parse($file->contents())->toText();
```

Runnable versions of both snippets are in [example/](example).

## Development

The toolchain runs in Docker, see [docs/docker.md](docs/docker.md):

```bash
docker compose run --rm composer install
docker compose run --rm phpunit
```

Without Docker: `composer install && composer test`

Documentation lives in [docs/](docs), entry point [AGENTS.md](AGENTS.md).
