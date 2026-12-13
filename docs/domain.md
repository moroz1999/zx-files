# Domain: ZX-Files

A library that parses ZX Spectrum container files — disk images and tape images — and exposes the files stored inside them together with their metadata and raw contents.

See [architecture.md](architecture.md) for implementation details.

---

## Containers

| Container | Kind | System | Parser | Doc |
|-----------|------|--------|--------|-----|
| TRD | Disk image | TR-DOS | `ZxSpectrum\TrDos\TrdParser` | [trd.md](formats/trd.md) |
| SCL | Disk archive | TR-DOS | `ZxSpectrum\TrDos\SclParser` | [scl.md](formats/scl.md) |
| TAP | Tape image | ZX ROM tape | `ZxSpectrum\Tape\TapParser` | [tap.md](formats/tap.md) |
| TZX | Tape image | ZX ROM tape | `ZxSpectrum\Tape\TzxParser` | [tzx.md](formats/tzx.md) |
| DSK | Disk image | +3DOS or AMSDOS (CP/M) | `ZxSpectrum\Plus3Dos\DskParser` | [dsk.md](formats/dsk.md) |
| FDI | Disk image | any — IS-DOS here | `Media\FdiImageReader` + a file system | [fdi.md](formats/fdi.md) |
| UDI | Disk image | any — IS-DOS here | `Media\UdiImageReader` + a file system | [udi.md](formats/udi.md) |
| OPD | Disk image | Opus DOS | `ZxSpectrum\OpusDos\OpdParser` | [opd.md](formats/opd.md) |
| MGT, IMG, SAM DSK | Disk image | GDOS / G+DOS, SAMDOS | `Mgt\MgtParser` | [mgt.md](formats/mgt.md) |
| D40, D80 | Disk image | MDOS | `ZxSpectrum\MDos\MDosParser` | [d80.md](formats/d80.md) |
| KDI, K-DOS DSK | Disk image | K-DOS | `ZxSpectrum\KDos\KDosFileSystem` | [kdi.md](formats/kdi.md) |
| TAR | Archive | none — paths of its own | `Archive\Tar\TarParser` | [tar.md](formats/tar.md) |

FDI and UDI are the odd ones in that table: they describe a physical floppy and say nothing
about what is recorded on it. The file system inside is detected separately — see
[isdos.md](formats/isdos.md) for the one supported so far.

All containers follow the same usage contract: a parser turns a `Binary` into an immutable
`Disk` or `Tape`.

```php
$volume = (new TrdParser())->parse(Binary::fromFile('demo.trd'));
foreach ($volume->files() as $file) {
    echo $file->fullName, ' ', $file->size, "\n";
    file_put_contents($file->fullName, $file->contents());
}
```

Every parser returns a `FileContainer`: a `root` directory holding files, plus whatever the
system itself records. Flat systems — TR-DOS, +3DOS and the tapes — put everything in the
root; containers that store paths, such as TAR, nest, and the traversal is the same either
way.

`ZxFiles\Detection\ContainerReader` recognises the container when the format is not known up
front and reports what it found — platform, system, format, and how sure it is. Only the
catalogue or block structure is decoded eagerly; file contents stay a lazy slice of the
container binary until `contents()` is called.

Track and sector numbers never appear in a result. Geometry is internal to the parsers and
exists only to locate the bytes of a file.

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

## +3DOS Files

+3DOS stores files in a CP/M 2.2 file system. A file is named 8.3, belongs to a user area
0–15, and is allocated in whole 128 byte records, so its stored length is rounded up from
the real one. Files saved by +3DOS itself carry a 128 byte header declaring the true length,
the file type — program, number array, character array, code — and the load parameters; the
same four types the tape headers use. Files written by CP/M programs carry no header.

User area 0 is the root; other user areas appear as directories named after the area.

---

## IS-DOS Files

IS-DOS addresses a device as 256 byte blocks and nests its catalogues up to six levels deep,
which makes it the only disk system here with real directories. A file is named 8.3, carries
a default load address, a date and a time, and lives either in one run of blocks or in
several, joined through a segment table. Its status register holds the usual protections
plus the two bits that decide how it is read at all: file or directory, segmented or
continuous.

---

## Opus DOS Files

Opus Discovery has a file system of its own: a flat catalogue of ten byte names, files in
contiguous runs of blocks, no allocation map and no deleted entries — removing a file removes
its record and the remaining ones shift up, so free space is whatever the runs do not cover.

The catalogue holds no file type. A file saved from BASIC starts with the same seven bytes
of ZX Spectrum header the tapes use, minus the name; files written as streams have none.

---

## GDOS and SAMDOS Files

The DISCiPLE, the +D and the SAM Coupé share a file system of fixed proportions: 80
catalogue records and no more, on four tracks that are never anything else. A record
carries a type, a ten byte name with nothing hidden in it, the number of sectors the file
takes, and a map of the sectors themselves — there is no global allocation map, so free
space is every data sector that no record claims.

Files are chained, not contiguous: each sector keeps 510 bytes and points at the next one.
Deleting sets the type to zero and leaves the record where it was, so an erased file is
still listed, with the caveat that the space it names may already belong to another file.

BASIC, arrays, CODE and SCREEN$ begin with a nine byte header that the catalogue repeats,
which is what gives an exact length; a 48K snapshot is always the whole of the RAM;
OPENTYPE counts across three bytes because it exists for files past 64K; and SPECIAL
declares nothing at all, so its whole allocation is what an honest extractor reports.

The SAM Coupé kept the same records and numbered its own types from 16, so a type is what
tells one computer's disk from the other's. A SAM file has no ZX header: its length is a
count of 16K pages and a remainder, which the record holds along with the page and address
the file loads at, and the file repeats all of it in a nine byte header of its own.

Neither system records a disk name.

---

## MDOS Files

The Didaktik D40 and D80 keep a file system of their own, and the only one here that looks
like MS-DOS: a disk that names itself, a FAT that chains the sectors of a file, and a
catalogue of 128 records. A record carries a ten character name, one letter of type that is
shown as an extension after a dot — `P` for a BASIC program, `B` for bytes, `N` and `C` for
arrays, `S` for a snapshot, `Q` for a sequence — the length, and what the ZX Spectrum header
would have said: a start address, or the line a program starts itself at.

Nothing is written in front of the file, so what a record describes is what the sectors hold.
Erasing overwrites the record instead of marking it, so an MDOS disk lists no deleted files.

The type is shown rather than interpreted, so a program may write a letter of its own; those
files come out with an unknown type and their letter kept as the extension.

---

## K-DOS Files

The Kempston Disc keeps a flat catalogue of 144 records on one track. A record carries a ten
character name with no extension, the type of a ZX Spectrum tape header, the length, the
autostart line of a program or the load address of code, and the first of the contiguous
1 KB blocks the file fills. Nothing is written in front of the file.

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
