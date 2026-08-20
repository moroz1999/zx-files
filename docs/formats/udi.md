# UDI

Ultra Disk Image: the byte stream actually recorded along each track, plus one clock bit per
byte. Nothing in the format says "sector" — sectors are recovered from the stream the way a
controller recovers them.

Reader: `ZxFiles\Media\UdiImageReader` (internal — an image is not a file system).

## Layout

| Offset | Size | Field |
|--------|------|-------|
| 0 | 4 | `UDI!` |
| 4 | 4 | File size, excluding the trailing CRC32 |
| 8 | 1 | Version |
| 9 | 1 | Highest cylinder number |
| 10 | 1 | Highest head number |
| 12 | 4 | Size of the header extension |

Then, per track in cylinder order with heads alternating: one byte of track type (0 for MFM),
two bytes of track length, the track data, and `ceil(length / 8)` bytes of clock marks. A
CRC32 of everything before it closes the file.

## Recovering sectors

Along the track:

```
[GAP][SYNC][A1 A1 FE][C H R N][CRC]     id address mark
[GAP][SYNC][A1 A1 FB][data ...][CRC]    data address mark
```

An id address mark names a sector: cylinder, head, **id**, and a size code. The data that
follows the next data mark is its contents; `F8` in place of `FB` marks deleted data. Images
differ in how many sync bytes they keep before a mark, so the mark is matched on the last
two.

## Why it matters

Because a raw track is preserved, a copy protection is preserved with it. The sample disk in
this repository carries one: **every track holds an extra 512 byte sector whose id differs
from track to track**, alongside the five standard 1024 byte sectors of an IS-DOS disk. The
loader checks for it; the file system never asks for that id, so reading files is unaffected.

This is the practical difference between the formats:

| Format | Holds | Non standard layout | Protections |
|--------|-------|---------------------|-------------|
| TRD | contents of standard TR-DOS sectors | no | no |
| FDI | sectors with their physical parameters | yes | partly |
| UDI | the track itself | yes | yes |
