# Testing

PHPUnit 12, tests in `tests/` under the `ZxFiles\Tests\` namespace, mirroring the `src/`
layout. Configuration lives in `phpunit.xml.dist`; deprecations, notices and warnings fail
the suite.

## Running

```bash
# In Docker (see docker.md)
docker compose run --rm phpunit

# A single file
docker compose run --rm phpunit tests/ZxSpectrum/Tape/TzxParserTest.php

# Locally
composer test
```

## Sample-based Tests

Every parser is verified against real container files stored in `samples/`, reached through
`ZxFiles\Tests\SampleFiles`. The established pattern is:

1. One test parses a sample and asserts the file count.
2. A `#[DataProvider]` supplies index, MD5 of contents, full name, and size for each file in
   that sample, and one test asserts all three per file.

Assert on the MD5 of `contents()` rather than on decoded structures — it pins the offset
arithmetic and the length calculation in one assertion. These MD5s are the regression
baseline of the library: they were carried unchanged through the 8.5 rewrite, and a change
to any of them must be explained, never adjusted to match new output.

Use PHPUnit attributes (`#[DataProvider]`, `#[CoversClass]`), not annotations. Provider
methods are `public static` and return rows keyed by parameter name.

## Rules

- Reference sample files with forward slashes (`__DIR__ . '/../../samples/name.tap'`). Backslash paths break on every platform except Windows, including the Docker container.
- Add a sample for every new format or every bug fix in an existing one. Damaged-file fixes must be covered by the file that exposed the bug.
- Do not modify existing sample files — they are the regression baseline.
- Verify a new expectation against the real file before writing it down. A guessed constant
  that happens to fail is noise; one that happens to pass is a silent lie.
- Damaged-input behavior belongs in unit tests on the reader (`TapeBlockReaderTest`), not
  only in end-to-end sample tests.
- A parser test asserts what the parser exposes: files, sizes, contents. Geometry is internal
  and is covered by `tests/Media/`, not through a container.
