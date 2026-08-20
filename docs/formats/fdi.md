# FDI

Floppy disk image that keeps the physical structure of a disk: per track, a list of sectors
with their id, size and flags. That is what a plain TRD dump cannot express — non standard
sector ids, mixed sector sizes, odd sector counts per track.

Reader: `ZxFiles\Media\FdiImageReader` (internal — an image is not a file system).

## Layout

| Offset | Size | Field |
|--------|------|-------|
| 0 | 3 | `FDI` |
| 3 | 1 | Write protect |
| 4 | 2 | Cylinders |
| 6 | 2 | Heads |
| 8 | 2 | Offset of the description text |
| 10 | 2 | Offset of the sector data |
| 12 | 2 | Size of the header extension |

Then one descriptor per track, in cylinder order with heads alternating:

| Size | Field |
|------|-------|
| 4 | Offset of this track's data, from the data offset |
| 2 | Reserved |
| 1 | Sector count |

followed by seven bytes per sector: cylinder, head, **sector id**, size code (`128 << n`),
flags, and a two byte offset of the sector's data within the track.

The cylinder and head recorded in a sector descriptor are what the controller would read
back, and a protection can write anything there, so the position of a track comes from the
descriptor order instead.

## What it can and cannot hold

FDI is sector oriented: it says "this track has a sector with this id, this size, and these
bytes". What lies between sectors — gaps, sync fields, marks — is not preserved, so
protections that depend on the shape of the track rather than on its sectors do not survive.
For that, see [udi.md](udi.md).
