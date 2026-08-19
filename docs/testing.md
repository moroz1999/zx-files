# Testing

PHPUnit 9, tests in `tests/`, mirroring the `src/` namespace layout (`tests/Disk/`, `tests/Tape/`).

## Running

```bash
# In Docker (see docker.md)
docker compose run --rm phpunit

# Locally
vendor/bin/phpunit tests
```

There is no `phpunit.xml`: the test path is passed on the command line, and autoloading comes from `vendor/autoload.php` loaded by the PHPUnit binary.

## Sample-based Tests

Every parser is verified against real container files stored in `samples/`. The established pattern is:

1. A first test parses a sample and asserts the file count, then **returns the parsed container**.
2. Follow-up tests take it via `@depends` and check individual files through a `@dataProvider` supplying index, MD5 of contents, full name, and size.

Assert on the MD5 of `getContents()` rather than on decoded structures — it pins both the offset arithmetic and the length calculation in one assertion.

## Rules

- Reference sample files with forward slashes (`__DIR__ . '/../../samples/name.tap'`). Backslash paths break on every platform except Windows, including the Docker container.
- Add a sample for every new format or every bug fix in an existing one. Damaged-file fixes must be covered by the file that exposed the bug.
- Do not modify existing sample files — they are the regression baseline.
