# Domain: ZX-Files

A library that parses ZX Spectrum container files — disk images and tape images — and exposes the files stored inside them together with their metadata and raw contents.

See [architecture.md](architecture.md) for implementation details.

---

## Containers

| Container | Kind | Class | Doc |
|-----------|------|-------|-----|
| TRD | Disk image (TR-DOS) | `ZxFiles\Disk\TrdParser` | [trd.md](formats/trd.md) |
| SCL | Disk archive (TR-DOS) | `ZxFiles\Disk\SclParser` | [scl.md](formats/scl.md) |
| TAP | Tape image | `ZxFiles\Tape\TapParser` | [tap.md](formats/tap.md) |
| TZX | Tape image | `ZxFiles\Tape\TzxParser` | [tzx.md](formats/tzx.md) |

All containers follow the same usage contract: a parser turns a `Binary` into an immutable
`Disk` or `Tape`.

```php
$disk = (new TrdParser())->parse(Binary::fromFile('demo.trd'));
foreach ($disk->files as $file) {
    echo $file->fullName(), ' ', $file->dataLength, "\n";
    file_put_contents($file->fullName(), $file->contents());
}
```

`ZxFiles\ContainerReader` picks the parser by extension or signature when the format is not
known up front. Only the catalogue or block structure is decoded eagerly; file contents stay
a lazy slice of the container binary until `contents()` is called.

---

## TR-DOS Files

A TR-DOS file is identified by an 8-character name plus a single-character extension, which defines the meaning of the header fields:

| Extension | Type | Meaningful header fields |
|-----------|------|--------------------------|
| `B` | BASIC program | program length, program + variables length |
| `C` | Code (binary) | start address, length |
| `D` | Data array | array length |
| `#` | Print/stream file | print number, length |

Files are stored as whole 256-byte sectors, 16 sectors per track. A file's data length is its declared length when that matches the allocated sectors, otherwise the full allocated sector span is used — damaged headers must not truncate real data.

Deleted files keep their directory entry with the first name byte replaced by `0x01`; they remain readable and are marked as deleted.

---

## Tape Files

A tape holds a flat sequence of blocks. The ZX Spectrum ROM loading scheme pairs blocks: a 17-byte **header block** followed by a **data block**. The header declares:

| Type | Meaning | Extra fields |
|------|---------|--------------|
| 0 | BASIC program | auto-start line, variable area start |
| 1 | Number array | — |
| 2 | Character array | — |
| 3 | Code | start address |

Blocks without a preceding valid header (custom loaders, turbo blocks, screens loaded by a game's own loader) are still exposed as files, named `dataNN` in sequence, with an undefined type. Nothing is silently dropped.

Extensions are derived from the type: BASIC → `B`, code → `C`, everything else has no extension.

---

## BASIC Listings

`ZxFiles\Basic\BasicProgramParser` decodes the tokenized ZX Spectrum BASIC format into a `BasicProgram` of numbered lines, rendered as text or HTML. Each line is a big-endian line number, a little-endian line length, then tokenized bytes. Bytes `0x00`–`0xFF` map through a token table covering ASCII, block-graphics characters, user-defined graphics (`[A]`–`[U]`), and BASIC keywords. Embedded binary number representations (the `0x0E` marker plus five bytes) are skipped, since the ASCII digits preceding them already carry the value.

Output is available as plain text or as HTML.

---

## Damaged Files

Real-world archive files are frequently truncated, padded with zeroes, or contain blocks with wrong lengths. Parsing is best-effort by design:
- Invalid block lengths are corrected or skipped rather than aborting the parse.
- Runs of zero bytes between blocks are consumed until the next plausible block start.
- Unknown TZX block identifiers are skipped by their declared size.
- A parse must always terminate, even when the structure at the end of the file is invalid.
