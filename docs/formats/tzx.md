# TZX

Tape image that preserves timing and structure information, so it can represent custom and turbo loaders that TAP cannot.

Parser: `ZxFiles\Tape\Tzx`.

## Header

| Offset | Size | Field |
|--------|------|-------|
| `0x00` | 7 | Signature `ZXTape!` |
| `0x07` | 1 | End-of-text marker `0x1A` |
| `0x08` | 1 | Major version |
| `0x09` | 1 | Minor version |

A binary without the signature parses to no files.

## Block Stream

After the header, each block starts with a one-byte id. The parser skips every block by its fixed or declared length, and extracts data only from the three ids that carry loadable bytes.

| ID | Block | Handling |
|----|-------|----------|
| `0x10` | Standard speed data | skip 2 timing bytes, then parse as TAP block |
| `0x11` | Turbo speed data | skip 15 timing bytes, then parse as TAP block |
| `0x14` | Pure data | skip 7 timing bytes, then parse as TAP block |
| `0x12` | Pure tone | skip 4 |
| `0x13` | Pulse sequence | skip count × 2 + 1 |
| `0x15` | Direct recording | not skipped — see below |
| `0x18` | CSW recording | skip declared dword + 4 |
| `0x19` | Generalized data | skip declared dword + 4 |
| `0x20` | Pause / stop the tape | skip 2 |
| `0x21`–`0x28` | Group, jump, loop, call, select | skip by declared or fixed size |
| `0x2A` | Stop the tape in 48K mode | skip 4 |
| `0x2B` | Set signal level | skip 5 |
| `0x30`–`0x35` | Text, message, archive info, hardware type, custom info | skip by declared length |
| `0x5A` | Glue block | skip 9 |

Unknown ids are ignored rather than fatal — the parser continues with the next byte.

Data blocks extracted here go through the same `TapParser` logic as TAP, so header/data pairing, file naming, and damaged-block recovery behave identically. See [tap.md](tap.md).

## Known Limitations

- `0x15` (Direct Recording) is not skipped by its length, so a file containing one will lose sync from that point on.
- Group, loop, and call structures are flattened: blocks are collected in file order, not in playback order.
