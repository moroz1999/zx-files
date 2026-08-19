# Architecture

Implementation details for the ZX-Files library. Domain concepts are in [domain.md](domain.md).

---

## Component Overview

```
Disk (abstract) ──► Trd / Scl ──► Disk\File[]      directory-based containers
Tape (interface) ─► Tap / Tzx ──► Tape\File[]      block-based containers
        │                │
        └── ByteParser ──┴── TapParser             shared byte and block primitives
```

Every container is a self-contained parser. There is no factory, no registry, and no shared base class between disks and tapes — only the shared traits below.

---

## `ZxFiles\ByteParser` (trait)

The single low-level read primitive, used by every parser and file class. All methods take the whole binary string plus an absolute offset:

- `parseByte($string, $offset)` — one unsigned byte
- `parseWord($string, $offset)` — little-endian 16-bit
- `parseDWord($string, $offset)` — little-endian 32-bit
- `parseWordBigEndian($string, $offset)` — big-endian 16-bit (BASIC line numbers)

Reads outside the string return `0` instead of raising an error. This is what allows the parsers to walk truncated files without guard clauses at every call site.

---

## Disk Containers (`ZxFiles\Disk\`)

`Disk` is an abstract base holding the binary, the parsed `File[]`, and the geometry/label metadata (`diskType`, `sides`, `tracks`, `filesNumber`, `freeSectors`, `deletedFiles`, `firstFreeTrack`, `firstFreeSector`). `setBinary()` stores the binary and calls the subclass `parseBinary()`.

`getData($start, $length)` slices container bytes with `getFilesDataOffset()` applied. That offset is the only difference in data addressing between the two disk formats:
- **TRD**: the image is a raw disk, so the offset is `0` and a file's data starts at `(track * 16 + sector) * 256`.
- **SCL**: files are stored back-to-back after the catalogue, with no gaps. Track/sector numbers are synthesized while parsing, and `filesDataOffset` compensates for the catalogue length and for the missing first (system) track.

`Disk\File` parses one directory entry (16 bytes for TRD, 14 for SCL — the SCL entry has no track/sector pair). Extension-specific fields are read from the same 9..12 byte range and interpreted according to the extension. Non-printable characters are stripped from names.

---

## Tape Containers (`ZxFiles\Tape\`)

`Tape` is a minimal interface — `getData($start, $bytes): string` — so a `Tape\File` can pull its contents from whichever container produced it.

`TapParser` is the trait shared by `Tap` and `Tzx`. It owns the current `$offset`, the binary, and the resulting `File[]`, and provides:

- `parseBlock()` — reads one length-prefixed block into a `Block` DTO and advances the offset.
- `getFileHeader()` — decodes a 17-byte header block into a `FileHeader` DTO.
- `parseBlocks()` — walks the collected blocks and pairs header + data blocks into `Tape\File` objects.
- `getData()` — the `Tape` interface implementation.

`Block` is an immutable DTO describing one block: type, owning tape, block start offset, block size, data length, data start offset, checksum. `FileHeader` is an immutable DTO of the decoded 17-byte header.

### Block Recovery Rules

`parseBlock()` is deliberately defensive, because tape dumps are frequently damaged:
- A declared size of `2` is treated as a broken length and corrected to `4`.
- A block that claims to be a header but is not exactly 17 data bytes long is reclassified as a data block.
- A declared size below `3` is not a block at all: zero bytes are consumed until the next non-zero byte, and the skipped region is returned as a data block. The offset always advances, so the parse cannot stall at the end of a corrupt file.

### TAP

`Tap::parseBinary()` loops `parseBlock()` from offset `0` until the end of the binary, then hands the block list to `parseBlocks()`. The TAP format is nothing but consecutive length-prefixed blocks.

### TZX

`Tzx::parseBinary()` first validates the `ZXTape!` signature and reads the major/minor version, then walks the block-id stream. Each id is handled by skipping its fixed or declared length; ids that carry loadable data (`0x10` standard speed, `0x11` turbo speed, `0x14` pure data) skip their timing preamble and then delegate to the same `parseBlock()` used by TAP. Unknown ids are ignored rather than fatal.

### File Assembly

`parseBlocks()` consumes the block list from the front:
- A 17-byte header block followed by a non-header block produces a typed `Tape\File` with name, length, and type-specific fields from the header.
- Anything else produces an untyped `Tape\File` named `dataNN`, so custom-loader blocks are still extractable.

`Tape\File::getContents()` slices `dataLength` bytes at `contentOffset` from the owning tape.

---

## `ZxFiles\BasicFile`

Standalone decoder, independent of any container: feed it the contents of a `B`-type file with `setBinary()`, then read `getStructure()` (line number → text), `getAsText()`, or `getAsHtml()`. `getStructure()` is parsed lazily and cached. Line numbers at or above `32938` mark the end of the program area (start of variables) and stop the walk.

---

## Adding a Format

1. Put disk formats in `src/Disk/`, tape formats in `src/Tape/`.
2. Reuse `ByteParser` for all reads, and `TapParser` for anything with ZX-standard tape blocks.
3. Keep offsets and structure sizes in named class constants.
4. Add a sample file to `samples/` and a test in `tests/` following the existing pattern (see [testing.md](testing.md)).
5. Document the layout in `docs/formats/`.
