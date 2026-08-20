# TAP

Tape image storing the byte stream the ZX Spectrum ROM would have read from tape, with all timing information discarded.

Parser: `ZxFiles\ZxSpectrum\Tape\TapParser`.

## Layout

The whole file is a sequence of blocks, with no file header and no terminator:

| Size | Field |
|------|-------|
| 2 | Block length (little-endian), counting flag + data + checksum |
| 1 | Flag byte — `0x00` header, `0xFF` data |
| n | Data |
| 1 | XOR checksum |

## Header Block (17 data bytes)

| Offset | Size | Field |
|--------|------|-------|
| 0 | 1 | Type: 0 program, 1 number array, 2 character array, 3 code |
| 1 | 10 | Name, space padded |
| 11 | 2 | Data block length |
| 13 | 2 | Auto-start line (program) / start address (code) |
| 15 | 2 | Variable area start (program) |

A header block is followed by the data block it describes; the pair becomes one file. Data blocks with no valid preceding header become untyped files named `dataNN`.

## Damaged Input

- Block length `2` is treated as a broken value and read as `4`.
- A `0x00` flag on a payload that is not exactly 17 bytes long is reclassified as data.
- A block length below `3` is not a block: zero padding is consumed until the next non-zero byte and returned as a data block, guaranteeing forward progress.
