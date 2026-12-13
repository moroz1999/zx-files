# KDI (K-DOS)

A Kempston Disc disk stored as an extended CPCEMU disk image (`EXTENDED CPC DSK File`). The
image format is the one in [dsk.md](dsk.md); the file system is K-DOS, the system of the
Kempston Disc interface (K-DOS 2.1 on the stock board, the same disks on the 128A6 board).
x128 names these images `.kdi`, but a K-DOS disk may also be published as `.dsk`.

File system: `ZxFiles\ZxSpectrum\KDos\KDosFileSystem`, read through
`Detection\DiskImageParser` with `Media\DskImageReader`.

## Geometry

| | Double sided | Single sided |
|---|---|---|
| Tracks | 80 | 40 |
| Sides | 2 | 1 |
| Sectors per track | 10, ids 0–9 | 10, ids 0–9 |
| Sector size | 512 | 512 |
| Blocks of 1 KB | 800 | 200 |

A logical sector *n* lies on track `n / (10 × sides)`, side `(n / 10) mod sides`, sector id
`n mod 10`: both sides of a track come before the next track. A block is logical sectors
`2b` and `2b + 1`.

Sector ids start at 0, which no Amstrad format uses, so a K-DOS disk is never taken for a
+3DOS or AMSDOS one.

## Catalogue

Track 20, side 0, whatever the disk's size.

Sector 0, the information sector:

| Offset | Length | Content |
|---|---|---|
| 3 | 10 | Disk name, padded with spaces |
| `0x1D` | 1 | Tracks |
| `0x1E` | 1 | Last sector id (9) |
| `0x1F` | 1 | Sides − 1 |
| `0x22` | 2 | Total blocks, LSB first (`0x0320` or `0x00C8`) |
| `0x60` | 160 | Block map, one bit a block, LSB first, 1 = used (not read) |
| `0x100` | 144 | One byte a catalogue slot: a hash of the name, 0 = free (not read) |

Nothing signs the disk. It is recognised by that geometry agreeing with itself — ten
sectors, one or two sides, `tracks × sides × 5` blocks — and with the media, whose first
track holds sectors 0 to 9.

Sectors 1–9: 144 records of 32 bytes. A record never used keeps the `0xA5` of formatting.

| Offset | Length | Content |
|---|---|---|
| 0 | 1 | 0 = in use |
| 2 | 1 | Type, as a tape header: 0 BASIC, 1 number array, 2 character array, 3 code |
| 3 | 10 | Name, padded with spaces; no extension |
| 13 | 2 | Length |
| 15 | 2 | Parameter 1: autostart line of a program, load address of code |
| 17 | 2 | Parameter 2: program length without variables for BASIC |
| 22 | 1 | Blocks |
| 23 | 2 | First block; a file's blocks are contiguous |

No header precedes a file's data. A record is read as a file only when it is in use, has a
known type and a printable name; a first block off the disk leaves that file truncated.

Not implemented: deleted files (how K-DOS marks an erased record is not established on a
sample), the block map and the name hashes.

Sample: `samples/K48_Myth.kdi` (Myth, x128).
