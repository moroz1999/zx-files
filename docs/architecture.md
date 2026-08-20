# Architecture

Implementation details for the ZX-Files library. Domain concepts are in [domain.md](domain.md).

---

## Layers

```
Binary ──► BinaryReader ──► format parsers ──► immutable result DTOs
  bytes      cursor           TrdParser        Disk  + DiskFile[]
             reads            SclParser        Tape  + TapeFile[]
                              TapParser
                              TzxParser
```

Every parser is a stateless service composed of smaller services. There is no shared base
class and no behavior trait: what used to be inherited is now injected, and each collaborator
is replaceable in isolation.

Nothing in the library mutates after construction except `BinaryReader`, which is the single
cursor object a parser walks the container with.

---

## `ZxFiles\Binary`

- **`Binary`** — immutable container bytes. Created with `Binary::fromString()` or
  `Binary::fromFile()`. Reads outside the data return neutral values (`0`, `''`), which is
  what lets parsers walk truncated files without a guard at every call site.
- **`BinaryReader`** — cursor over a `Binary`: `readByte()`, `readWord()`, `readTriplet()`,
  `readDWord()`, `readWordBigEndian()`, `readString()`, `seek()`, `skip()`, `peekByte()`,
  `hasMore()`. Reads advance the offset even past the end of the data, so a malformed
  structure can never trap a parser on the same offset twice.
- **`BinarySlice`** — a region of a `Binary`, resolved lazily by `bytes()`. Files hold a slice
  instead of a copy, so parsing a 640 KB disk image never duplicates its contents in memory.

---

## `ZxFiles\Disk`

| Class | Role |
|-------|------|
| `TrdParser`, `SclParser` | `DiskImageParser` implementations, one per container |
| `CatalogueEntryReader` | Decodes one catalogue entry; shared by both containers |
| `CatalogueEntry` | Decoded entry, before it is bound to a position in the container |
| `DiskGeometry` | Sector arithmetic: byte offsets, sectors per length, total capacity |
| `DiskPlacement` | Track/sector position, with `advance()` for sequential allocation |
| `Disk`, `DiskFile` | Immutable result |
| `DiskType`, `DiskFileType` | Disk geometry code and TR-DOS extension |
| `Info\*` | Extension-specific part of an entry |

TRD and SCL entries are identical except for the trailing track/sector pair, so both parsers
call the same `CatalogueEntryReader` with a different entry length. TRD reads the placement
from the entry; SCL synthesizes it by advancing `DiskPlacement` file by file, exactly as
TR-DOS would allocate it, and tracks the data offset alongside.

Instead of six nullable fields for four mutually exclusive extension layouts, each entry
carries one `Info\DiskFileInfo`: `BasicProgramInfo`, `CodeInfo`, `DataArrayInfo`, or
`PrintInfo`. An unrecognised extension is read as code, which is what TR-DOS itself assumes.

A declared length is trusted only when it agrees with the allocated sectors; otherwise the
whole allocation is exposed, so a damaged header cannot truncate real data.

---

## `ZxFiles\Tape`

| Class | Role |
|-------|------|
| `TapParser`, `TzxParser` | `TapeImageParser` implementations, one per container |
| `TapeBlockReader` | Reads one length prefixed block, including damaged input recovery |
| `TapeHeaderReader` | Decodes the 17 byte ROM header |
| `TapeFileAssembler` | Pairs header and data blocks into files |
| `Tape`, `TapeFile`, `TapeBlock`, `TapeHeader` | Immutable results |
| `TapeBlockLayout`, `TapeBlockType`, `TapeFileType`, `TzxBlockId` | Format vocabulary |

### Block layouts

`TapeBlockLayout` is what makes one block reader serve both containers:

| Layout | Length field | Framing | Used by |
|--------|--------------|---------|---------|
| `Standard` | 2 bytes | flag byte + payload + XOR checksum | TAP, TZX `0x10` |
| `Turbo` | 3 bytes | flag byte + payload + XOR checksum | TZX `0x11` |
| `PureData` | 3 bytes | none — every byte is payload | TZX `0x14` |

### Recovery rules

`TapeBlockReader` never fails and never stalls:
- A declared size of `2` is a known corruption of the flag/checksum pair and is read as `4`.
- A header flag on a payload that is not exactly 17 bytes is reclassified as data.
- A size below the three byte minimum is not a block: the zero padding that separates damaged
  blocks is consumed until the next non-zero byte and reported as its own block.

### File assembly

`TapeFileAssembler` walks the block list, pairing a 17 byte header block with the block that
follows it. It looks ahead instead of consuming, so a header followed by another header does
not swallow the second one. Blocks that do not fit the ROM scheme are exposed as `dataNN`.

### TZX traversal

`TzxParser` validates the signature, then walks the id stream. `TzxBlockId::dataLayout()`
answers which blocks carry loadable bytes; `TzxBlockId::preambleSize()` gives the timing bytes
between the id and the payload. Everything else is skipped by its declared or fixed size.
An unknown id makes the rest of the stream unreadable, so traversal stops there and keeps
whatever was collected.

---

## `ZxFiles\Basic`

`BasicProgramParser` decodes the tokenized BASIC program area into a `BasicProgram` of
`BasicLine` objects, rendered by `toText()` or `toHtml()`. `BasicTokenTable` holds one entry
per byte value. Embedded binary numbers (marker `0x0E` plus five bytes) are skipped, because
the ASCII digits before the marker already carry the value. Line numbers at or above
`32938` mark the variables area and end the program.

---

## `ZxFiles\ContainerReader`

Convenience service for callers that do not know which container they hold: it picks the
parser by file extension and falls back to signature detection (`SINCLAIR`, `ZXTape!`, then
the TRD information sector). Returns `Disk|Tape`.

---

## Errors

Parsers are best-effort by design and do not throw on damaged content. They throw only when
the binary is not the claimed container at all:

| Exception | Cause |
|-----------|-------|
| `InvalidContainerException` | Signature mismatch (SCL, TZX) |
| `UnsupportedContainerException` | `ContainerReader` recognises no format |
| `UnreadableFileException` | `Binary::fromFile()` cannot read the path |

All of them implement `ZxFilesException`.

---

## Adding a Format

1. Put disk formats in `src/Disk/`, tape formats in `src/Tape/`.
2. Implement `DiskImageParser` or `TapeImageParser`; inject the readers you reuse through the
   constructor with a default instance, never through inheritance.
3. Read bytes only through `BinaryReader`, and keep offsets and structure sizes in typed
   class constants.
4. Register the extension in `ContainerReader`.
5. Add a sample to `samples/` and a test (see [testing.md](testing.md)), then document the
   layout in `docs/formats/`.
