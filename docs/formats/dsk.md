# DSK (Amstrad family)

CPCEMU disk image. Two layers stack here, and they are independent: the image describes the
media, while the file system inside it belongs to the Amstrad CP/M family — +3DOS on a
Spectrum +3, AMSDOS on an Amstrad CPC. A `.dsk` file alone does not say which.

```
                    CP/M 2 disk file system
                              │
                ┌─────────────┴─────────────┐
          Amstrad CPC                  Amstrad PCW
            AMSDOS                      CP/M Plus
              │                              │
     CPC SYSTEM / DATA                 PCW disk format
                                             │
                                       Spectrum +3
                                          +3DOS
```

The geometry is nearly identical across the family — 9 sectors of 512 bytes per track — and
what separates the formats is the reserved tracks and the physical sector numbering:

| Format | Tracks | Reserved | Sector ids | Block | Directory |
|--------|-------:|---------:|------------|------:|----------:|
| Spectrum +3 / PCW 180K | 40 × 1 | 1 | `0x01`–`0x09` | 1024 | 64 entries |
| PCW 720K | 80 × 2 | 1 | `0x01`–`0x09` | 2048 | 256 entries |
| CPC SYSTEM | 40 × 1 | 2 | `0x41`–`0x49` | 1024 | 64 entries |
| CPC DATA | 40 × 1 | 0 | `0xC1`–`0xC9` | 1024 | 64 entries |

+3DOS reads all of these, and so does this parser. It identifies the format from the disk
specification when one is present, and from the sector numbering when it is not — which is
also why a disk recognised by numbering alone is reported as `Probable`: the numbering names
the format, not what wrote the disk.

Parser: `ZxFiles\ZxSpectrum\Plus3Dos\DskParser`.

## Image Layout

| Offset | Size | Content |
|--------|------|---------|
| `0x00` | 34 | Signature — `MV - CPC…` (standard) or `EXTENDED CPC DSK File…` |
| `0x22` | 14 | Creator name |
| `0x30` | 1 | Tracks |
| `0x31` | 1 | Sides |
| `0x32` | 2 | Track size including its info block (standard images only) |
| `0x34` | … | Track size table, one byte per track, size ÷ 256 (extended images only) |

Tracks follow the 256 byte header, cylinder by cylinder with sides alternating.

### Track Info Block (256 bytes)

| Offset | Size | Field |
|--------|------|-------|
| `0x00` | 12 | `Track-Info\r\n` |
| `0x10` | 1 | Track number |
| `0x11` | 1 | Side number |
| `0x14` | 1 | Sector size code — `128 << N` |
| `0x15` | 1 | Sector count |
| `0x16` | 1 | GAP#3 length |
| `0x17` | 1 | Filler byte |
| `0x18` | 8 × n | Sector info list |

Each sector info entry is track, side, **sector id**, size code, two FDC status bytes, and —
in extended images — the actual stored length. Sector data follows the info block in list
order, but a sector is addressed by its **id**, not by its position: +3 disks number sectors
from 1, Amstrad formats from `0x41` or `0xC1`.

## Disk Specification

+3DOS writes the geometry into the first sector of track 0:

| Offset | Field |
|--------|-------|
| 0 | Disk type — 0 = +3 180K, 1 = CPC system, 2 = CPC data, 3 = PCW 720K |
| 1 | Side arrangement — bits 0–1: 0 single sided, otherwise double sided |
| 2 | Tracks per side |
| 3 | Sectors per track |
| 4 | Sector size, `128 << n` |
| 5 | Reserved tracks |
| 6 | Block size, `128 << n` |
| 7 | Directory blocks |
| 8–9 | Gap lengths, used only for formatting |

When the block is missing or implausible, the geometry of the standard format named by the
type byte is used instead.

## File System

CP/M 2.2: 32 byte directory entries in the first blocks of the data area.

| Offset | Size | Field |
|--------|------|-------|
| 0 | 1 | User number 0–15, `0xE5` free, `0x20` disc label |
| 1 | 8 | Name, high bit of each byte carries an attribute |
| 9 | 3 | Extension — high bits: read-only, system, archived |
| 12 | 1 | Extent counter, low |
| 13 | 1 | Byte count of the last record |
| 14 | 1 | Extent counter, high |
| 15 | 1 | Records used in this extent, 128 bytes each |
| 16 | 16 | Allocation block pointers — one byte each, or words once the disk holds more than 255 blocks |

A file longer than one entry can address continues in further entries with higher extent
numbers; entries are matched by user number and name, ordered by extent, and their blocks
concatenated. Because allocation is by whole 128 byte records, the stored length is rounded
up from the real one.

User areas other than 0 are exposed as directories named after the area.

## File Headers

The file system is shared, the metadata inside files is not. +3DOS writes a 128 byte
`PLUS3DOS` header; AMSDOS writes a different 128 byte header of its own. Neither system
recognises the other's, and each treats such a file as headerless. This parser reads the
+3DOS header only; a file carrying an AMSDOS header is exposed with `header` set to null and
`payload()` equal to `contents()`.

## +3DOS File Header

Files saved by +3DOS itself start with a 128 byte header:

| Offset | Size | Field |
|--------|------|-------|
| 0 | 8 | `PLUS3DOS` |
| 8 | 1 | `0x1A`, soft end of file |
| 9 | 1 | Issue number |
| 10 | 1 | Version number |
| 11 | 4 | Length of the file including this header |
| 15 | 1 | File type — 0 program, 1 number array, 2 character array, 3 code |
| 16 | 2 | Length of the data |
| 18 | 2 | Auto-start line, or start address for code |
| 20 | 2 | Offset to variables |
| 127 | 1 | Checksum — sum of the preceding 127 bytes, modulo 256 |

`contents()` returns the file exactly as stored, header included; `payload()` returns the
data without it. Files written by CP/M programs have no header, and then the two agree.

The checksum is a useful self-test: if the allocation blocks were mapped onto sectors
incorrectly, it is the first thing that stops matching.
