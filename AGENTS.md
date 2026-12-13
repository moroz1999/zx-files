# AGENTS.md

This file contains the most CRITICAL rules that ALL agents must follow.
You MUST read the MD files linked in this document which are relevant to the current task.

## CRITICAL RULES

### General
- Keep it simple, don't invent unnecessary checks.
- Before each new task, read `AGENTS.md` and review the relevant rules if task scope differs from previous.
- All documentation and code comments MUST be in English, even if the user communicates in Russian or another language.
- After completing a task, re-read the task description and verify every point.
- After finishing the task code, it is necessary to read the rules on this topic from the .md docs once again and double-check your changes.
- Before starting a task, you MUST read the relevant documents from the DOCUMENTATION TREE below.
- Documentation updates must be placed in the appropriate .md file (e.g., PHP rules in php.md, container layouts in docs/formats/).
- Any new knowledge about a container format must be added to a document in `docs/formats/` and linked from `domain.md`.
- Documentation additions in `docs` must be concise, clear, and only about the core points.
- ALWAYS add newly created files to GIT immediately after creation.
- When the IDE is in 'Ask' (readonly) mode, it is STRICTLY FORBIDDEN to do anything except answering the user's question. No file modifications or tool calls that change state are allowed.
- ALWAYS use MCP tools (JetBrains IDE) when available for code search, file reading, navigation, and locating files, methods, and classes instead of Grep/Glob/Read/Bash.
- When checking file problems via IDE (`get_file_problems`), ALWAYS request ALL severity levels (`errorsOnly: false`). Never use `errorsOnly: true` or rely on the default — weak warnings (unused imports, unused parameters, etc.) must be caught too.
- Do not scan the whole project by file extension. Use targeted paths or direct file reads instead.
- Do not run naive recursive searches over the entire repository. Pick the specific directories from the documented project structure that match the task.

### Parsers
- The public contract of every container is the same: a `ContainerParser` turns a `Binary`
  into a `FileContainer` — a root `Directory` of `File`s, with contents kept as a lazy
  `BinarySlice`.
- Parsers live under `<Platform>\<System>\`. Anything crossing those boundaries (byte
  access, media decoding, shared catalogue engines) belongs in its own namespace and is
  injected.
- Text is never decoded implicitly. Names and contents stay as recorded; UTF-8 conversion is
  offered through `Text\TextDecoder` and lookups always match the raw name.
- Media geometry — tracks, sectors, interleave — is INTERNAL. It must never appear in a
  type a parser returns.
- A disk image format and a file system are separate axes. Media readers implement
  `MediaImageReader` and produce a `SectorImage`; file systems implement `FileSystemParser`
  and read one. Never bind a file system to one image format.
- Share logic by injecting a service, never by extending a base class or using a trait.
- A parser must never fail on damaged input and must never loop endlessly. Both are regressions, and both have happened before.
- Any change to parsing logic requires a sample-based test — see [docs/testing.md](docs/testing.md).

## DOCUMENTATION TREE

Read ONLY the documents relevant to your task.

### Core Documentation
- **[docs/domain.md](docs/domain.md)** — Supported containers, TR-DOS and tape file semantics, BASIC listings
- **[docs/architecture.md](docs/architecture.md)** — Namespace layout, contracts, media layer, detection, block recovery rules

### Formats
- **[docs/formats/trd.md](docs/formats/trd.md)** — TRD disk image layout
- **[docs/formats/scl.md](docs/formats/scl.md)** — SCL disk archive layout
- **[docs/formats/tap.md](docs/formats/tap.md)** — TAP tape image layout
- **[docs/formats/tzx.md](docs/formats/tzx.md)** — TZX tape image layout and block ids
- **[docs/formats/dsk.md](docs/formats/dsk.md)** — DSK image, +3DOS disk specification, CP/M directory
- **[docs/formats/tar.md](docs/formats/tar.md)** — TAR archive, esxDOS distribution trees
- **[docs/formats/fdi.md](docs/formats/fdi.md)** — FDI disk image, sector level layout
- **[docs/formats/udi.md](docs/formats/udi.md)** — UDI disk image, raw tracks and protections
- **[docs/formats/isdos.md](docs/formats/isdos.md)** — IS-DOS blocks, catalogues, segments
- **[docs/formats/opd.md](docs/formats/opd.md)** — Opus Discovery image and catalogue
- **[docs/formats/mgt.md](docs/formats/mgt.md)** — MGT/IMG images, GDOS/G+DOS catalogue, chains, allocation maps
- **[docs/formats/d80.md](docs/formats/d80.md)** — D40/D80 images, MDOS boot sector, FAT and catalogue
- **[docs/formats/kdi.md](docs/formats/kdi.md)** — KDI (DSK) images, K-DOS information sector and catalogue

### Backend (PHP)
- **[docs/php.md](docs/php.md)** — PHP 8.5 standards, composition over inheritance, immutability, type safety, binary parsing rules

### Tooling
- **[docs/testing.md](docs/testing.md)** — PHPUnit setup and sample-based test pattern
- **[docs/docker.md](docs/docker.md)** — Local PHP/Composer/PHPUnit toolchain in Docker

### Format knowledge
- Everything known about a container format lives in `docs/formats/`. When a format detail is
  established — from a specification, a manual, or an experiment on a sample — write it there
  in the same pass, including what is NOT yet implemented. Nobody should have to find the
  source twice.
- Record corrections next to the fact they correct: where a specification and a real image
  disagree, say which one the code follows and why.

## COMMANDS

```bash
# Install dependencies
docker compose run --rm composer install

# Tests
docker compose run --rm phpunit

# One test file
docker compose run --rm phpunit tests/Tape/TzxParserTest.php
```
