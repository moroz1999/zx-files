# SCL

TR-DOS disk archive. Unlike TRD it is not a disk dump: only real files are stored, packed back-to-back with no free space and no disk information sector.

Parser: `ZxFiles\ZxSpectrum\TrDos\SclParser`.

## Layout

| Offset | Size | Content |
|--------|------|---------|
| `0x00` | 8 | Signature `SINCLAIR` |
| `0x08` | 1 | Number of files |
| `0x09` | 14 × N | Catalogue entries |
| after | … | File data, contiguous, in catalogue order |
| end | 4 | Checksum (not verified by this library) |

A binary without the `SINCLAIR` signature parses to no files.

## Catalogue Entry (14 bytes)

Identical to the TRD entry minus the trailing track/sector pair — SCL stores no placement, so the parser assigns track/sector while walking the catalogue, starting at track 1 sector 0 and advancing by each file's sector count.

| Offset | Size | Field |
|--------|------|-------|
| 0 | 8 | Name |
| 8 | 1 | Extension |
| 9 | 2 | Extension-dependent |
| 11 | 2 | Extension-dependent |
| 13 | 1 | Length in sectors |

## Synthesized Metadata

Since there is no information sector, the parser reports fixed geometry (disk type `22`, 2 sides, 80 tracks, empty label) and derives `freeSectors` from the total capacity minus the space consumed by the catalogue's files. `filesDataOffset` shifts data addressing to compensate for the header, the catalogue length, and the absent system track.
