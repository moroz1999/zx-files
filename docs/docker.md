# Docker

Local PHP toolchain, so nothing has to be installed on the host. Defined by `docker-compose.yml` and `docker/php/`.

## Services

| Service | Purpose |
|---------|---------|
| `php` | PHP 8.5 CLI with Xdebug — entrypoint is `php` |
| `phpunit` | Same image, entrypoint `vendor/bin/phpunit`, driven by `phpunit.xml.dist` |
| `composer` | Official `composer:2` image, entrypoint `composer` |

The project directory is mounted at `/app` in every service, so edits on the host take effect immediately without rebuilding.

## Usage

```bash
# Build the PHP image (once, and after changing the Dockerfile or php.ini)
docker compose build php

# Install dependencies
docker compose run --rm composer install

# Run the test suite
docker compose run --rm phpunit

# Run a single test file
docker compose run --rm phpunit tests/ZxSpectrum/Tape/TzxParserTest.php

# Run an example script
docker compose run --rm php example/extract.php samples/b2bf.scl

# Interactive shell
docker compose run --rm --entrypoint bash php
```

## PHP Configuration

`docker/php/php.ini` is mounted into `conf.d`. It enables full error reporting and Xdebug in trigger mode (port 9003, IDE key `PHPSTORM`), so debugging starts only when the request carries the trigger — normal test runs stay fast.

Extensions installed beyond the CLI defaults: `mbstring`, `zip`, `xdebug`.
