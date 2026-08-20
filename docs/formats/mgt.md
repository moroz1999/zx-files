# MGT (GDOS / G+DOS)

A headerless dump of a DISCiPLE or +D disk. The file system on it is GDOS, or G+DOS on the
+D — the same thing for reading purposes.

Parser: `ZxFiles\ZxSpectrum\GDos\` (**in progress** — see the status note at the end).

## Geometry and image order

The standard double density disk:

| | |
|---|---|
| Cylinders | 80 |
| Sides | 2 |
| Sectors per track | 10 |
| Sector size | 512 bytes |
| Image length | 819 200 bytes |

Nothing in the file declares any of this, so the length is the only fingerprint — and it is
not always conclusive:

| Geometry | Length |
|----------|-------:|
| 40 tracks, 1 side | 204 800 |
| 40 tracks, 2 sides | 409 600 |
| 80 tracks, 1 side | 409 600 |
| 80 tracks, 2 sides | 819 200 |

409 600 bytes is ambiguous between 40 × 2 and 80 × 1; it has to be settled by the track
addresses the catalogue actually uses. Nearly every surviving image is 80 × 2.

Two orderings exist for the same file system, and the extension is the only hint:

- **`.mgt`** — cylinder by cylinder, sides alternating: `T0S0, T0S1, T1S0, T1S1, …`
- **`.img`** — all of side 0, then all of side 1: `T0S0, T1S0, … T79S0, T0S1, …`

```
.mgt: trackIndex = cylinder * sides + side
.img: trackIndex = side * cylinders + cylinder

offset = (trackIndex * 10 + sector - 1) * 512
```

The original DISCiPLE could also format single density with 256 byte sectors. That is a
different animal and should not be guessed at from an ordinary `.mgt`.

## Addressing

GDOS puts the side in the **top bit of the track byte**, and numbers sectors from one:

```
side     = (trackByte & 0x80) != 0 ? 1 : 0
cylinder =  trackByte & 0x7F
sector   =  1 … 10
```

So track bytes 0–79 are side 0, and 128–207 are side 1.

## The directory and its trap

The directory is **tracks 0–3 of side 0**: 4 × 10 × 512 = 20 480 bytes, 80 entries of 256
bytes, two per sector. It is a fixed size — 80 files, no more.

In a `.mgt` image those four tracks are **not contiguous**, because the side 1 tracks sit
between them:

```
offset 0      cylinder 0 side 0   directory
offset 5120   cylinder 0 side 1   data
offset 10240  cylinder 1 side 0   directory
offset 15360  cylinder 1 side 1   data
offset 20480  cylinder 2 side 0   directory
```

Reading `image[0:20480]` as the directory produces a blend of catalogue and file data. Entry
*n* has to be located properly:

```
sectorIndex = (n * 256) / 512
cylinder    = sectorIndex / 10
sector      = sectorIndex % 10 + 1
side        = 0
offset in the sector = (n % 2) * 256
```

## Directory entry (256 bytes)

| Offset | Size | Field |
|--------|------|-------|
| `0x00` | 1 | Status: file type in bits 0–4, protected in bit 6, hidden in bit 7 |
| `0x01` | 10 | Name, space padded — all ten bytes |
| `0x0B` | 2 | Number of sectors, **big-endian** |
| `0x0D` | 1 | First sector: track byte, side in bit 7 |
| `0x0E` | 1 | First sector: sector number, 1–10 |
| `0x0F` | 195 | Sector allocation map |
| `0xD2` | 46 | Type-specific metadata |

The sector count is the one big-endian word in a structure whose other words are
little-endian.

```
type      = entry[0] & 0x1F
protected = entry[0] & 0x40
hidden    = entry[0] & 0x80
```

### File types

| Type | Meaning | | Type | Meaning |
|-----:|---------|-|-----:|---------|
| 0 | erased / free | | 7 | SCREEN$ |
| 1 | ZX BASIC | | 8 | SPECIAL |
| 2 | ZX number array | | 9 | 128K snapshot |
| 3 | ZX string array | | 10 | OPENTYPE |
| 4 | ZX CODE | | 11 | EXECUTE |
| 5 | 48K snapshot | | 12, 13 | UNI-DOS directory / create |
| 6 | Microdrive image | | 16+ | SAM Coupé and other extensions |

`0x84` is a hidden CODE file, `0xC4` a hidden and protected one.

Unlike Opus DOS, the type is explicit and the name is exactly the ten bytes — nothing about
the file is hidden in its last character.

## Sector allocation map

Every entry carries its own 195 byte map: 1560 bits, one per data sector, LSB first. There
is no global map on the disk — a file's own map *is* its allocation record, and free space is
whatever no live entry claims:

```
usedMap = bitmap(file1) | bitmap(file2) | …
free    = 1560 - popcount(usedMap)
```

The map covers the data area only, so the four directory tracks are not in it:

```
side 0: bitIndex = (cylinder - 4) * 10 + sector - 1        bits 0 … 759
side 1: bitIndex = 760 + cylinder * 10 + sector - 1        bits 760 … 1559

byte = bitIndex >> 3, bit = bitIndex & 7
```

760 + 800 = 1560, which is exactly the map's capacity.

## Sector chain

The map says *which* sectors a file holds; the order comes from a chain. Every data sector
is 510 bytes of file plus a pointer:

| Offset | Size | Field |
|--------|------|-------|
| `0x000` | 510 | File data |
| `0x1FE` | 1 | Next track, side in bit 7 |
| `0x1FF` | 1 | Next sector |

`00 00` ends the chain. So a sector carries 510 usable bytes, not 512, and the advertised
780K of a formatted disk is physical capacity rather than payload.

## Length of a file

The chain gives whole sectors; the exact length depends on the type.

**BASIC, arrays, CODE, SCREEN$** begin with a nine byte header, repeated in the catalogue at
bytes 211–219 of the entry (note that byte 210 is *not* part of it):

| Offset | Size | Field |
|--------|------|-------|
| 0 | 1 | ZX Spectrum file type |
| 1 | 2 | Payload length |
| 3 | 2 | Start address, or first parameter |
| 5 | 2 | Second parameter |
| 7 | 2 | Auto-start line or address |

```
storedLength = 9 + payloadLength
sectors      = ceil(storedLength / 510)
```

The manual's own example checks out: a CODE file of 6656 bytes takes ⌈6665 / 510⌉ = 14
sectors, and the catalogue shows 14.

Extraction takes the chained data, drops the nine byte header, and cuts to the payload
length — the tail of the last sector is padding, not file.

**48K snapshot** is a fixed 49 152 bytes, ⌈49152 / 510⌉ = 97 sectors, with the CPU registers
in the entry at bytes 220–241.

**OPENTYPE** counts differently, because it exists for files past 64K:

```
length = entry[210] * 65536 + littleEndian16(entry[212..213])
```

**SPECIAL** has no length anywhere: the program that wrote it owns the meaning of bytes
211–255. An honest extractor reports `sectorCount × 510` and does not invent a length.

## Erased entries and end of directory

```
type == 0                 the slot is free and will be reused by the next SAVE
entry[1] == 0             the used part of the directory ends here
```

Mask before testing: the upper bits of byte 0 are attributes, so compare `entry[0] & 0x1F`
rather than the whole byte.

## What makes this file system pleasant to validate

GDOS records the same facts twice, which turns into free consistency checks:

```
directory sectorCount == length of the sector chain
directory sectorCount == popcount(allocation map)
every sector of the chain is marked in the map
the chain terminates at (0, 0) and never revisits a sector
no sector is claimed by two live entries
```

A disk that fails any of these is damaged, or is not a standard GDOS disk.

## Implementation status

Written so far: `Media\ImageLayout` and `Media\RawImageReader` (both orderings, geometry from
the image length), `GDos\GDosFileType`, `GDos\SectorAddress`, `GDos\AllocationBitmap`,
`GDos\GDosFileHeader`.

Still to do: the catalogue reader, the chain walker, `GDosFile` / `GDosVolume` /
`GDosFileSystem`, registration of `ContainerFormat::Mgt` and `ContainerFormat::Img` with
`System::GDos`, the validator built from the invariants above, and tests against
`samples/Outlet (Issue 014).mgt`.
