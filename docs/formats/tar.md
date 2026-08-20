# TAR

POSIX ustar archive. Not a ZX format at all — it is how a directory tree is shipped, and on
the Spectrum side that is how esxDOS software is distributed: unpack the archive onto the SD
card and the game is where the loader expects it.

Parser: `ZxFiles\Archive\Tar\TarParser`.

## Layout

A header block per entry, each followed by its data padded to whole 512 byte blocks. Two
empty blocks end the archive.

### Header (512 bytes)

| Offset | Size | Field |
|--------|------|-------|
| 0 | 100 | Name |
| 100 | 8 | Mode, octal |
| 108 | 8 | Owner id, octal |
| 116 | 8 | Group id, octal |
| 124 | 12 | Size in bytes, octal |
| 136 | 12 | Modification time, octal |
| 148 | 8 | Header checksum, octal |
| 156 | 1 | Type flag |
| 157 | 100 | Link target |
| 257 | 6 | Magic `ustar` |
| 263 | 2 | Version |
| 265 | 32 | Owner name |
| 297 | 32 | Group name |
| 345 | 155 | Path prefix, prepended to the name |

The checksum is the sum of every header byte with its own field read as spaces. It validates
each entry independently, so a wrong length shows up at once as the next header failing.

Numeric fields are ASCII octal digits. GNU tar switches to big-endian base 256 for values
that do not fit, marking it with the high bit of the first byte.

### Type flags

| Flag | Meaning | Handling |
|------|---------|----------|
| `0`, `\0`, `7` | Regular file | Exposed as a file |
| `5` | Directory | Creates the directory even when it holds no files |
| `L` | GNU long name | Its data is the name of the next entry |
| `1`, `2`, `3`, `4`, `6` | Links and devices | Skipped |
| `x`, `g` | Pax extended headers | Skipped |

## Directories

Every other container in this library is flat, and their roots hold everything. A tar stores
a path per entry, so this is the one whose directory tree is real: `DirectoryBuilder` turns
the paths into nested `Directory` objects, and `root()->find('DIR/FILE.EXT')` resolves them.

## Classification

A tar claims no platform and no file system — `Platform::Generic` and `System::None`. What
lives inside belongs to whichever system wrote it: in the esxDOS case, `.BAS` files carrying
the same 128 byte `PLUS3DOS` header +3DOS uses, so they go straight through
[the +3DOS header reader](dsk.md) and the BASIC decoder.
