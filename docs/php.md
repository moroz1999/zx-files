# PHP

The library targets **PHP 8.5** and uses its type system fully: readonly classes, enums,
typed class constants, `#[\Override]`, and `#[\NoDiscard]` on calls whose result is the
whole point of making them.

## Core Principles
- Use rules of SOLID principles.
- Use strict mode.
- ALWAYS use full variable names.
- ALWAYS use imports (`use`) for classes and namespaces. Fully qualified names in the code are prohibited.
- NEVER add unnecessary duplicate type casting.
- Use typed constants (e.g., `public const int SECTOR_LENGTH = 256;`).
- Place constants and properties at the beginning of the class, before any methods.

## Namespaces
- Parsers live under `<Platform>\<System>\`, e.g. `ZxFiles\ZxSpectrum\TrDos\`. One namespace
  per system, named after what a user would call it.
- Anything shared across platforms or systems — byte access, media decoding, a CP/M
  directory engine — gets its own namespace and is injected into the parsers that need it.
  Never duplicate it per platform, and never reach for a base class to share it.
- Media layout is internal. Tracks, sectors and geometry must not appear in any type a
  parser returns.

## Composition over Inheritance
- Do NOT introduce abstract base classes to share behavior between parsers, and do NOT use
  traits to inject methods. Both hide the real dependency graph. Inject a collaborator
  through the constructor instead, with a default instance (`= new TapeBlockReader()`) so
  the simple call site stays a one-liner.
- A class that varies by format implements an interface (`DiskImageParser`,
  `TapeImageParser`), it does not extend a sibling.
- Shared byte-level access belongs to `BinaryReader`, shared entry decoding to a reader
  service. If two parsers need the same logic, extract a service, never a parent.
- Mark every implementation `final readonly` unless it owns a cursor or other mutable state.

## Immutability and Type Safety
- DTOs must be 100% immutable. Use `readonly class` and constructor property promotion.
- Services and other stateless classes should be marked as `readonly class` if all their properties are immutable (e.g., dependencies injected via constructor). When a class is `readonly`, individual `readonly` modifiers on properties are redundant and should be omitted.
- Every property, parameter, and return value must carry a native type. `@return mixed` is never acceptable.
- Result objects expose public readonly properties, not getters, and interfaces declare them
  as interface properties (`public string $fullName { get; }`). Hooked properties cannot live
  in a `readonly class`, so a derived value is a plain property computed in the constructor.
  Methods are for values that are resolved lazily, such as `contents()`.
- Prefer a small typed sub-object over a row of mutually exclusive nullable fields. Four
  extension layouts became four `Info\DiskFileInfo` implementations instead of six nullables.

## Coding Style
- Methods must follow SRP: each method does one thing. Extract private methods if a method handles multiple concerns or becomes hard to read at a glance.
- If nesting exceeds 2–3 levels, refactor: extract methods, use early returns, or split the logic.
- Avoid "comment ladders" (multiple sequential comments describing every line of code).
- Avoid inline method calls in conditions if they represent a state. Assign the result to a descriptive variable instead:
  ```php
  $isDeleted = $file->isDeleted();
  if ($isDeleted) { ... }
  ```
  instead of `if ($file->isDeleted()) { ... }`.
- Do NOT add a BOM header to any file.
- ALWAYS use strict comparisons (`===`, `!==`). Avoid "falsy" and "truthy" checks (e.g., use `if ($var === true)` instead of `if ($var)`). This matters especially in binary parsers, where `0`, `''`, and `null` are all meaningful values.
- Use the **`is` prefix** for boolean accessors (e.g. `isDeleted(): bool`). Do NOT use `get` for booleans. Use `has` only when the meaning is presence/cardinality (`hasFiles()`). `get` stays for non-boolean accessors (`getDataLength()`, `getTrack()`).
- Do NOT use magic numbers. Use class constants for single values or Enums for sets of related values. Byte offsets and structure sizes inside format parsers must be named constants.
- Do NOT use `const array` for a closed set of allowed string/int values (e.g., file types, disk types, block types). Use a backed `enum` instead — it provides type safety, exhaustiveness checks, and eliminates `in_array` validation boilerplate.

## Binary Parsing
- All byte-level reads go through `BinaryReader`. Do NOT re-implement `ord()`/`substr()` arithmetic in individual parsers.
- Parsers must survive damaged input: never assume a length field, offset, or block chain is valid. Reads past the end of the binary return neutral values instead of throwing.
- Every loop over blocks, sectors, or files must advance the offset unconditionally, so a malformed structure cannot produce an endless loop.
- Do not throw on unknown block types or unexpected identifiers — skip the unparseable region and continue, so one broken block does not lose the rest of the file.

## Text
- Never decode text implicitly. Names and file contents are exposed as stored; conversion to
  UTF-8 goes through `Text\TextDecoder` and is the caller's decision, because the character
  set belongs to the disk, not to the format.
- A lookup — `Directory::file()`, `find()` — always matches on the raw name. Converted names
  are for display only.

## Post-Task Checklist
- After finishing work on any PHP files, request IDE diagnostics (errors, warnings, notices) for all modified files via the MCP IDE tool and fix all reported issues in added code before considering the task done.
- Run the test suite (see [testing.md](testing.md)); parser changes must be covered by a sample-based test.
