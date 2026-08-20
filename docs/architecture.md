# Architecture

Implementation details for the ZX-Files library. Domain concepts are in [domain.md](domain.md).

---

## Layers

```
Binary ──► ContainerParser ──► FileContainer ──► Directory ──► File
 bytes      per format          per system       folders       contents()
                │
                └── Media\*  (internal: sectors, geometry — never leaves the parser)
```

The public surface is a file system: directories and files. How the bytes are laid out on
the media — tracks, sectors, interleave — is private to the parser that reads them.

---

## Namespaces

Parsers are grouped by **platform** and **system**, because that is how a user thinks about
a container ("a TR-DOS disk", "a SAM Coupé tape"). What crosses those boundaries lives in
its own namespace and is **injected**, never inherited.

| Namespace | Holds |
|-----------|-------|
| `ZxFiles\` | Cross-cutting contracts: `File`, `Directory`, `DirectoryBuilder`, `FileContainer`, `ContainerParser`, and the `Platform` / `System` / `ContainerFormat` enums |
| `ZxFiles\Binary\` | Byte access: `Binary`, `BinaryReader`, `BinarySlice` |
| `ZxFiles\Media\` | Internal media decoding: `SectorImage`, `RawSectorImage`, `DskImageReader`, `FdiImageReader`, `UdiImageReader` |
| `ZxFiles\FileSystem\` | The `FileSystemParser` seam: a file system read off a surface, whatever image it came from |
| `ZxFiles\CpM\` | The CP/M file system engine, shared by every system built on it |
| `ZxFiles\ZxSpectrum\TrDos\` | TRD and SCL parsers, catalogue reading, TR-DOS file model |
| `ZxFiles\ZxSpectrum\Plus3Dos\` | DSK parser, +3DOS disk specification and file headers |
| `ZxFiles\ZxSpectrum\IsDos\` | IS-DOS file system: boot block, block device, catalogues, segments |
| `ZxFiles\ZxSpectrum\OpusDos\` | Opus Discovery: OPD images and their catalogue |
| `ZxFiles\ZxSpectrum\Tape\` | TAP and TZX parsers, block reading, tape file model |
| `ZxFiles\Archive\Tar\` | TAR archive parser |
| `ZxFiles\Detection\` | `ContainerReader`, `Detection`, `DetectedContainer`, `Confidence` |
| `ZxFiles\Basic\` | Tokenized BASIC decoding |
| `ZxFiles\Text\` | Character set conversion to UTF-8 |

The three axes exist twice, deliberately: as **code layout** (namespaces) and as **data**
(enums on the parser and on the detection result). They do not form a tree — one media
format carries several systems and one system spans several platforms — which is why the
media layer is a collaborator rather than a parent class.

---

## Contracts

```php
interface ContainerParser {
    public ContainerFormat $format { get; }
    public function detect(Binary $binary): ?Detection;    // null = not my format
    public function parse(Binary $binary): FileContainer;
}

final readonly class Detection {
    public Platform $platform;
    public System $system;
    public ContainerFormat $format;
    public Confidence $confidence;
}

interface FileContainer {
    public string $label { get; }
    public Directory $root { get; }
    public function files(): array;     // flat, across all directories
}

interface File {
    public string $name { get; }
    public string $extension { get; }
    public string $fullName { get; }
    public int $size { get; }
    public bool $isDeleted { get; }
    public function contents(): string;
    public function isTruncated(): bool;
}
```

Interface properties (PHP 8.4) keep the result objects property-shaped. Since hooked
properties cannot live in a `readonly class`, derived values such as `fullName` are plain
properties computed in the constructor.

System-specific detail stays on the concrete type, not in the interface: `TrDosFile` adds
`sectorsLength` and an `Info\TrDosFileInfo`, `TapeFile` adds `startAddress` and
`autoStartLine`. Callers that need it type against the concrete class.

---

## `ZxFiles\Binary`

- **`Binary`** — immutable container bytes (`fromString()`, `fromFile()`). Reads outside the
  data return neutral values, which is what lets parsers walk truncated files without a
  guard at every call site.
- **`BinaryReader`** — cursor: `readByte/readWord/readTriplet/readDWord/readWordBigEndian/`
  `readString/seek/skip/peekByte/hasMore`. Reads advance past the end, so a malformed
  structure can never trap a parser on one offset.
- **`ByteSource`** — where a file's bytes come from, resolved only when asked for.
  `BinarySlice` is one contiguous region; `ByteSequence` chains several, which is what a
  block allocated file system needs since nothing guarantees a file is contiguous. Files
  hold a source, not a copy, so parsing a 640 KB image never duplicates it in memory.

---

## `ZxFiles\Media` (internal)

`SectorGeometry` owns sector arithmetic (sector length, sectors per track, sides, tracks,
reserved system tracks) and `SectorAddress` is a track/sector pair that can `advance()`.

Media and file system are independent, and `SectorImage` is the seam between them: a surface
addressable by cylinder, head and sector id. An FDI or UDI image may carry TR-DOS, CP/M,
IS-DOS or a layout that answers to nothing, so `Detection\DiskImageParser` reads the media
once and asks each `FileSystemParser` which one recognises it.

Four image kinds exist so far:

- **`RawSectorImage`** — the bytes are a straight dump of the surface, so an address is a
  multiplication. TRD today, the SAM Coupé 800K formats later.
- **`DskImageReader` / `DskSectorImage`** — CPCEMU images, where every track carries a
  descriptor and every sector an id. Nothing can be located by multiplication; sectors are
  addressed by id, which is what lets the same reader serve +3 disks numbering from 1 and
  Amstrad media numbering from `0x41` or `0xC1`.
- **`FdiImageReader`** — a physical floppy described sector by sector: id, size, flags and
  an offset per sector. Holds layouts a TRD dump cannot, such as the 5 × 1024 byte tracks of
  an IS-DOS disk numbered 1, 2, 3, 4, 9.
- **`UdiImageReader`** — the raw track: sectors are recovered from the byte stream by
  finding address marks, exactly as a controller would. Copy protections survive in the
  image and are simply never asked for — the IS-DOS sample here carries an extra sector per
  track with an id that changes from track to track.

Nothing from this namespace appears in a parser's result.

---

## `ZxFiles\ZxSpectrum\TrDos`

`TrdParser` and `SclParser` both delegate to `CatalogueEntryReader`: TRD entries are 16 bytes
with a trailing track/sector pair, SCL entries 14 bytes without one, and everything before
that is identical.

- **TRD** builds a `RawSectorImage` from the geometry the information sector declares, and
  reads each file at the address its entry carries.
- **SCL** is an archive with no media at all: the data offset simply advances by each file's
  allocation, so no sector image is involved.

Both return a `TrDosVolume` — a flat catalogue whose `root` holds every file, plus TR-DOS
specifics (`diskType`, `freeSectors`, `deletedFilesCount`).

Instead of nullable fields for four mutually exclusive extension layouts, an entry carries
one `Info\TrDosFileInfo`: `BasicProgramInfo`, `CodeInfo`, `DataArrayInfo`, or `PrintInfo`.
An unrecognised extension is read as code, which is what TR-DOS itself assumes.

A declared length is trusted only when it agrees with the allocated sectors; otherwise the
whole allocation is exposed, so a damaged header cannot truncate real data.

---

## `ZxFiles\CpM`

The CP/M 2.2 file system, kept apart from any platform because +3DOS, CP/M proper and the
SAM Coupé all sit on it. `DiskParameterBlock` derives the constants a directory needs —
sectors per block, directory entry count, pointer width, extent mask. `DirectoryEntryReader`
decodes one 32 byte entry, masking the attribute bits out of the name.
`CpMDirectoryReader` joins entries into files: a file longer than one entry continues in
further entries numbered by extent, so entries are matched by user and name, sorted by
extent, and their allocation blocks concatenated into a `ByteSequence`.

Nothing here knows about disks. The caller passes a closure resolving a block number to
bytes, which is how the same engine serves a raw dump and a DSK image alike.

---

## `ZxFiles\ZxSpectrum\Plus3Dos`

`DskParser` wires three independent pieces together and adds nothing but the mapping between
them: `DskImageReader` gives addressable sectors, `DiskFormat` and `DiskSpecification` say
how the file system is laid out, and `CpMDirectoryReader` reads the catalogue.

Which member of the Amstrad family a disk belongs to is decided per binary: the +3DOS disk
specification in the first sector of track 0 when it is present and agrees with the media,
otherwise the physical sector numbering — `0x01` for +3 and PCW, `0x41` for CPC SYSTEM,
`0xC1` for CPC DATA. That is what lets one parser serve both `System::Plus3Dos` and
`System::Amsdos`, exactly as +3DOS itself reads CPC disks.

The mapping is the only +3DOS-specific arithmetic: allocation blocks are counted from the
end of the reserved tracks, sides alternate cylinder by cylinder, and sector ids start where
the format puts them.

`Plus3DosFile::contents()` returns the file as stored; `payload()` drops the 128 byte +3DOS
header for the files that have one. That header carries a checksum over its own bytes, which
doubles as a self-test of the block mapping — see [formats/dsk.md](formats/dsk.md).

---

## `ZxFiles\ZxSpectrum\Tape`

`TapParser` and `TzxParser` share `TapeBlockReader`, `TapeHeaderReader` and
`TapeFileAssembler`. A tape has no file system, so `Tape` puts every file in the root and
keeps the raw `blocks` for callers interested in the recording itself.

### Block layouts

`TapeBlockLayout` is what lets one block reader serve both containers:

| Layout | Length field | Framing | Used by |
|--------|--------------|---------|---------|
| `Standard` | 2 bytes | flag byte + payload + XOR checksum | TAP, TZX `0x10` |
| `Turbo` | 3 bytes | flag byte + payload + XOR checksum | TZX `0x11` |
| `PureData` | 3 bytes | none — every byte is payload | TZX `0x14` |

### Recovery rules

`TapeBlockReader` never fails and never stalls:
- A declared size of `2` is a known corruption of the flag/checksum pair and is read as `4`.
- A header flag on a payload that is not exactly 17 bytes is reclassified as data.
- A size below the three byte minimum is not a block: the zero padding between damaged
  blocks is consumed until the next non-zero byte and reported as its own block.

`TapeFileAssembler` pairs a 17 byte header block with the block that follows it, looking
ahead instead of consuming, so a header followed by another header does not swallow the
second. Blocks that do not fit the ROM scheme surface as `dataNN`.

`TzxParser` walks the id stream: `TzxBlockId::dataLayout()` says which blocks carry loadable
bytes, `preambleSize()` gives the timing bytes before the payload, and everything else is
skipped by its declared or fixed size.

---

## `ZxFiles\ZxSpectrum\IsDos`

The only nesting file system here. IS-DOS addresses a device as 256 byte blocks, so
`BlockDevice` is the one place that knows about tracks: it turns a block number into a
position along a track and maps that position onto a physical sector id through the
numbering table in the boot block.

`IsDosFileSystem` walks catalogues recursively. A catalogue's first descriptor describes the
catalogue itself and names the segment table holding the rest of it; every other directory is
reached the same way through the entry in its parent. Files are continuous or segmented, and
`IsDosFileData` resolves either kind lazily.

See [formats/isdos.md](formats/isdos.md) for the layouts.

---

## `ZxFiles\ZxSpectrum\OpusDos`

The simplest disk system here, and a useful contrast: a flat catalogue of contiguous extents
with no allocation map at all. `OpdParser` reads the image directly — an OPD is a plain
sector dump, so it needs no media layer — and the only subtlety is that Opus numbers blocks
from zero starting at the *second* sector.

Files carry the ZX Spectrum SAVE header, which `SpectrumFileHeader` reads only when its
declared length agrees with the catalogue: a file written as a stream has no header, and
stripping seven bytes off it would corrupt it.

`SpectrumFileType` lives one level up, in `ZxFiles\ZxSpectrum\`, because the tapes, +3DOS
and Opus all use the same four types.

---

## `ZxFiles\Archive\Tar`

The one container whose directories are real. Every disk system here is flat, so their roots
hold everything; a tar stores a path per entry, and `DirectoryBuilder` turns those paths into
a nested `Directory` tree — the same builder a hierarchical file system such as IS-DOS will
use later.

A tar belongs to no computer, so it reports `Platform::Generic` and `System::None`. What is
inside belongs to whoever wrote it: esxDOS `.BAS` files carry the same `PLUS3DOS` header the
+3 uses, so they pass straight through the +3DOS and BASIC layers.

---

## `ZxFiles\Text`

Nothing in the library decodes text on its own: names and contents are kept exactly as they
were stored, because only the caller knows which character set a disk used. `TextDecoder`
converts on request — `Charset::Cp866` for IS-DOS and the Russian software around it,
`Charset::Sinclair` for the ZX Spectrum's own set, which reuses the BASIC token table since
that is the same table. `toText()` also turns the carriage returns these systems end lines
with into newlines.

IS-DOS is the one system that also exposes converted names, as `displayName` and
`displayPath` beside the raw ones, since its catalogues are routinely Russian.

---

## `ZxFiles\Detection`

`ContainerReader` asks every parser `detect()` and keeps the strongest answer; the file
extension only breaks ties between equal confidences. Platform and system come from the
`Detection` a parser returns rather than from the parser itself, because a container format
does not fix them — a DSK image holds +3DOS on a Spectrum or AMSDOS on an Amstrad CPC. The
result is a `DetectedContainer`:

```php
$detected = (new ContainerReader())->readFile('game.trd');

$detected->platform;      // Platform::ZxSpectrum
$detected->system;        // System::TrDos
$detected->format;        // ContainerFormat::Trd
$detected->confidence;    // Confidence::Certain
$detected->root();        // Directory
$detected->files();       // list<File>
```

`Confidence` exists because media alone is not proof: a TRD shaped binary is `Probable`
until the TR-DOS marker in the information sector confirms it, since IS-DOS uses the same
media, and an Amstrad disk recognised by sector numbering alone is `Probable` because the
numbering names the format, not what wrote the disk. Signatures (`SINCLAIR`, `ZXTape!`) and
an on-disk specification block are `Certain`. TAP, having no signature at all, is recognised
structurally and never rises above `Probable`.

---

## Errors

Parsers are best-effort and do not throw on damaged content. They throw only when the binary
is not the claimed container: `InvalidContainerException` (signature mismatch),
`UnsupportedContainerException` (nothing recognises it), `UnreadableFileException`. All
implement `ZxFilesException`.

---

## Adding a Format

1. Pick the namespace by platform and system: `ZxFiles\SamCoupe\SamDos\`,
   `ZxFiles\ZxSpectrum\Plus3Dos\`, and so on.
2. Implement `ContainerParser`. Return the platform and system from `detect()`, not from a
   fixed property: a container format does not always determine them.
3. Reuse the media layer for sector addressing, and add a new image type there if the format
   is not a raw dump. Keep it internal: the result exposes files, not geometry.
4. Reuse a catalogue engine if one fits (a CP/M directory reader will serve +3DOS, CP/M and
   SAM Coupé alike); otherwise add one next to the system that owns it.
5. Return a `FileContainer` whose `root` holds the directory tree; flat systems put
   everything in the root.
6. Register the parser in `ContainerReader::defaultParsers()` and add its case to the
   `Platform` / `System` / `ContainerFormat` enums.
7. Add a sample to `samples/` and a test (see [testing.md](testing.md)), then document the
   layout in `docs/formats/`.
