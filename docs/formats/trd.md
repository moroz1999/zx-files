# TRD

Raw TR-DOS floppy disk image. The file is a byte-for-byte dump of the disk surface: 256-byte sectors, 16 sectors per track.

Parser: `ZxFiles\ZxSpectrum\TrDos\TrdParser`.

## Layout

| Offset | Size | Content |
|--------|------|---------|
| `0x0000` | 2048 | Catalogue — up to 128 entries of 16 bytes |
| `0x0800` | 256 | Disk information sector |
| `0x0900` | … | File data, addressed by track/sector |

The catalogue ends at the first entry whose first byte is `0x00`.

## Disk Information Sector (`0x0800`)

| Offset | Size | Field |
|--------|------|-------|
| `+225` | 1 | First free sector |
| `+226` | 1 | First free track |
| `+227` | 1 | Disk type |
| `+228` | 1 | Number of files |
| `+229` | 2 | Free sectors |
| `+244` | 1 | Number of deleted files |
| `+245` | 8 | Disk label |

Disk type: `22` = 80 tracks / 2 sides, `23` = 40/2, `24` = 80/1, `25` = 40/1.

## Catalogue Entry (16 bytes)

| Offset | Size | Field |
|--------|------|-------|
| 0 | 8 | Name (space padded; first byte `0x01` = deleted) |
| 8 | 1 | Extension (`B`, `C`, `D`, `#`) |
| 9 | 2 | Extension-dependent (start address / print number) |
| 11 | 2 | Extension-dependent (length / array length) |
| 13 | 1 | Length in sectors |
| 14 | 1 | Start sector |
| 15 | 1 | Start track |

File contents begin at `(track * 16 + sector) * 256`.
