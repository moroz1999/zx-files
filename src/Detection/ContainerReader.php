<?php

declare(strict_types=1);

namespace ZxFiles\Detection;

use ZxFiles\Archive\Tar\TarParser;
use ZxFiles\Binary\Binary;
use ZxFiles\ContainerFormat;
use ZxFiles\ContainerParser;
use ZxFiles\Exception\UnsupportedContainerException;
use ZxFiles\Platform;
use ZxFiles\System;
use ZxFiles\Media\DskImageReader;
use ZxFiles\Media\FdiImageReader;
use ZxFiles\Media\UdiImageReader;
use ZxFiles\Mgt\MgtParser;
use ZxFiles\ZxSpectrum\IsDos\IsDosFileSystem;
use ZxFiles\ZxSpectrum\MDos\MDosParser;
use ZxFiles\ZxSpectrum\OpusDos\OpdParser;
use ZxFiles\ZxSpectrum\KDos\KDosFileSystem;
use ZxFiles\ZxSpectrum\Plus3Dos\DskParser;
use ZxFiles\ZxSpectrum\Tape\TapParser;
use ZxFiles\ZxSpectrum\Tape\TzxParser;
use ZxFiles\ZxSpectrum\TrDos\SclParser;
use ZxFiles\ZxSpectrum\TrDos\TrdParser;

/**
 * Entry point for callers that do not know what they are holding. Each parser reports its
 * own platform, system and format, so adding a container format never touches this class
 * beyond the list below.
 */
final readonly class ContainerReader
{
    /** @var list<ContainerParser> */
    private array $parsers;

    public function __construct(ContainerParser ...$parsers)
    {
        $this->parsers = $parsers === [] ? self::defaultParsers() : array_values($parsers);
    }

    /**
     * @return list<ContainerParser>
     */
    public static function defaultParsers(): array
    {
        $fileSystems = [new IsDosFileSystem()];

        return [
            new SclParser(),
            new TzxParser(),
            new TarParser(),
            new OpdParser(),
            new MgtParser(),
            new MgtParser(ContainerFormat::Img),
            new MDosParser(),
            new DskParser(),
            // K-DOS disks are DSK images too, numbered from sector 0, which no Amstrad format is
            new DiskImageParser(new DskImageReader(), [new KDosFileSystem()], ContainerFormat::Kdi),
            new DiskImageParser(new FdiImageReader(), $fileSystems, ContainerFormat::Fdi),
            new DiskImageParser(new UdiImageReader(), $fileSystems, ContainerFormat::Udi),
            new TrdParser(),
            new TapParser(),
        ];
    }

    #[\NoDiscard]
    public function readFile(string $path): DetectedContainer
    {
        $binary = Binary::fromFile($path);
        $parser = $this->parserFor($binary, $this->formatHint($path));
        if ($parser === null) {
            throw UnsupportedContainerException::forPath($path);
        }

        return $this->read($binary, $parser);
    }

    #[\NoDiscard]
    public function read(Binary $binary, ?ContainerParser $parser = null): DetectedContainer
    {
        $parser ??= $this->parserFor($binary);
        if ($parser === null) {
            throw UnsupportedContainerException::forPath('<binary>');
        }

        $detection = $parser->detect($binary);

        return new DetectedContainer(
            platform: $detection?->platform ?? Platform::ZxSpectrum,
            system: $detection?->system ?? System::ZxRomTape,
            format: $parser->format,
            container: $parser->parse($binary),
            confidence: $detection?->confidence ?? Confidence::Probable,
        );
    }

    /**
     * Recognises a container without decoding its contents.
     */
    public function detect(Binary $binary, ?ContainerFormat $hint = null): ?ContainerParser
    {
        return $this->parserFor($binary, $hint);
    }

    private function parserFor(Binary $binary, ?ContainerFormat $hint = null): ?ContainerParser
    {
        $best = null;
        $bestConfidence = null;

        foreach ($this->parsers as $parser) {
            $confidence = $parser->detect($binary)?->confidence;
            if ($confidence === null) {
                continue;
            }

            // The file name only breaks ties; a signature always outranks it.
            $hintMatches = $hint !== null && $parser->format === $hint;
            if ($best === null
                || $confidence->value > $bestConfidence->value
                || ($confidence === $bestConfidence && $hintMatches)
            ) {
                $best = $parser;
                $bestConfidence = $confidence;
            }
        }

        return $best;
    }

    private function formatHint(string $path): ?ContainerFormat
    {
        return ContainerFormat::fromExtension(pathinfo($path, PATHINFO_EXTENSION));
    }
}
