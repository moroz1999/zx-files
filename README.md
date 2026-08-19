# PHP-based ZX Spectrum file parsers

## Disk images:
* TRD
* SCL

## Tape images:
* TAP
* TZX

## Development

The toolchain runs in Docker, see [docs/docker.md](docs/docker.md):

```bash
docker compose run --rm composer install
docker compose run --rm phpunit
```

Without Docker: `vendor/bin/phpunit tests`

Documentation lives in [docs/](docs), entry point [AGENTS.md](AGENTS.md).
