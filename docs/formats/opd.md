# OPD (Opus Discovery)

A plain dump of the sectors of an Opus Discovery disk — no header, no signature. Its length
is the fingerprint. By philosophy it sits with TRD and MGT rather than with FDI or UDI: it
holds logical sectors and nothing about the physical recording.

Parser: `ZxFiles\ZxSpectrum\OpusDos\OpdParser`. The `.opu` extension is the same format.

## Geometry

| | |
|---|---|
| Tracks | 40 |
| Sectors per track | 18 |
| Sector size | 256 bytes |
| Sides | 1 or 2 |
| Single sided image | 184 320 bytes |
| Double sided image | 368 640 bytes |

Sectors run 1 to 18 along a track; tracks run in cylinder order with sides alternating —
track 0 side 0, track 0 side 1, track 1 side 0, and so on. Because the logical order matches
that layout, a block number is a straight offset into the image.

The hardware is a WD1770 controller and 3.5" disks, 180K per side. An extended Opus with a
newer ROM formats 80 × 2 × 10 × 512 bytes instead; the catalogue does not change, only the
geometry and the block size, which is why the length is computed from the block size rather
than from a constant.

## Blocks

Opus numbers blocks **from zero, starting at the second sector of the disk** — the first
sector holds the system loader and is outside the block space. So block *n* lives at image
offset `(n + 1) × 256`, and a 184 320 byte image holds 719 blocks. The end marker of the
catalogue names that number, which makes it a free consistency check.

## Catalogue

It begins at block 0 and consists of 16 byte records:

| Offset | Size | Field |
|--------|------|-------|
| 0 | 2 | Bytes used in the last block minus one, in bits 0–11; system flags in bits 12–15 |
| 2 | 2 | First block |
| 4 | 2 | Last block, inclusive |
| 6 | 10 | Name |

```
size = (lastBlock - firstBlock) × blockSize + (word & 0x0FFF) + 1
```

The first record describes the catalogue itself: its first block is 0 and its name is the
disk title. The last record closes the catalogue — its last block is `0xFFFF` and its first
block is the size of the block space.

**All ten trailing bytes are the name.** Opus DOS stores no file type in the catalogue.

## Allocation

| | |
|---|---|
| Model | contiguous extents |
| FAT | none |
| Bitmap | none |
| Deleted entries | none — the record is removed and the rest shift up |
| Free space | the gaps between extents |

Deleting a file leaves a gap, and `MOVE "d";1 TO "d";1` compacts the disk by moving files
together. Free space is what the extents do not cover.

## The ZX Spectrum header

A file written with SAVE begins with seven bytes — the cassette header without its ten byte
name, which the catalogue already holds:

| Offset | Size | Field |
|--------|------|-------|
| 0 | 1 | File type: 0 program, 1 number array, 2 character array, 3 code |
| 1 | 2 | Length of the data |
| 3 | 2 | Auto-start line, or the load address for code |
| 5 | 2 | Start of the variable area |

A file written as a stream through `OPEN #` has no header at all, so the seven bytes are
never dropped blindly: they are read only when the declared length matches what the
catalogue says the file holds. `contents()` returns the file as stored, `payload()` without
the header.

## An observation about names

On the sample disk every CODE file ends its name with `0xAF`, which is the `CODE` token in
the ZX Spectrum character set — and every one of them really is type 3. Tempting as it looks,
that is a convention of whoever wrote the disk, one level above the file system: to Opus DOS
`"editorial\xAF"` is simply a ten byte name. The parser treats it as such.
