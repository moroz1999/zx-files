# IS-DOS

File system of IS-DOS, the Iskra Soft operating system for the ZX Spectrum. It is not tied
to any image format: the samples here are an FDI and a UDI, and the same catalogue would be
read from a raw dump just as well.

Parser: `ZxFiles\ZxSpectrum\IsDos\IsDosFileSystem`.

## Blocks

IS-DOS addresses every device as a run of **256 byte blocks**, whatever the physical sector
size is. On an 800K disk of 1024 byte sectors, one sector is four blocks.

A block number becomes a place on the surface like this: the sector index is the block
divided by the blocks per sector, its position along the track is that index modulo the
sectors per track, and the **sector numbering table** in the boot block maps that position
onto the physical sector id. The table is numbered from zero while the sectors themselves
are numbered from one.

## Boot block (block 0)

| Offset | Size | Field |
|--------|------|-------|
| 0 | 2 | Reserved |
| 2 | 8 | Device name |
| 10 | 3 | `DSK` — the IS-DOS marker |
| 18 | 2 | Device size in blocks |
| 20 | 2 | First block of the main catalogue |
| 22 | 1 | Cylinders |
| 23 | 1 | Disk type: bit 0 chooses 40 or 80 tracks, bit 1 one or two sides |
| 24 | 1 | Sector size: 1, 2 or 4 for 256, 512 or 1024 bytes |
| 25 | 1 | Sectors per track |
| 27 | 1 | Checksum of `????_dos.sys` |
| 30 | 2 | Date |
| 32 | 32 | Descriptor of `????_dos.sys` |
| 64 | 16 | Sector numbering table |

Block 1 holds the allocation bitmap, one bit per block.

## File descriptor (32 bytes)

| Offset | Size | Field |
|--------|------|-------|
| 0 | 8 | Name |
| 8 | 3 | Type |
| 11 | 1 | Status register |
| 12 | 2 | Default load address |
| 14 | 3 | Length in bytes |
| 17 | 2 | First block, or the block of the segment table |
| 19 | 1 | Special |
| 26 | 2 | Checksum |
| 28 | 2 | Time |
| 30 | 2 | Date |

### Status register

Each bit reads as "clear means the first, set means the second":

| Bit | Meaning |
|-----|---------|
| 0 | deleted / exists |
| 2 | read protected |
| 3 | write protected |
| 4 | visible / hidden |
| 5 | file / directory |
| 6 | segmented / continuous |
| 7 | delete protected |

A catalogue is always segmented, which is how the `0xFF` system entries — `device.sys` and
`boot.sys`, describing the system areas — are told apart from real directories despite
having the directory bit set.

## Segments

A continuous file starts at the block its descriptor names. A segmented one names a block
holding a **segment table**: a count byte followed by one three byte record per run — two
bytes of starting block, one byte of block count. Concatenating the runs and cutting to the
declared length gives the file.

## Catalogues

A catalogue is a run of 32 byte descriptors, and its **first entry describes the catalogue
itself** in a different, 23 byte layout:

| Offset | Size | Field |
|--------|------|-------|
| 0 | 8 | Name |
| 8 | 3 | Type, spaces |
| 11 | 1 | Status register |
| 12 | 2 | First block of the parent catalogue |
| 14 | 2 | Size of the catalogue in bytes |
| 16 | 1 | Nesting level |
| 17 | 2 | Block of the segment table |
| 19 | 2 | First block of the catalogue |
| 21 | 1 | Number of entries |
| 22 | 1 | Number of entries that are not directories |

The boot block points straight at the first block of the main catalogue; every other
catalogue is reached through the segment table named by its entry in the parent. Up to 128
entries per catalogue and six levels of nesting.

## Character set

IS-DOS writes names and text files in **CP866**, the DOS Cyrillic code page — box drawing
characters included, since its interfaces are drawn with them. Names are kept exactly as
recorded, because that is what a lookup matches on; `ZxFiles\Text\TextDecoder` converts them
and file contents to UTF-8, and `IsDosFile` carries `displayName` and `displayPath` already
converted.

```php
$file->fullName;        // "\xE6\xE3\xAA\xA5\xAD.tab" — as on the disk
$file->displayPath;     // "RES/цукен.tab"
(new TextDecoder())->toText($file->contents());
```
