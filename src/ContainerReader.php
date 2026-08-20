<?php

declare(strict_types=1);

namespace ZxFiles;

use ZxFiles\Binary\Binary;
use ZxFiles\Disk\Disk;
use ZxFiles\Disk\DiskImageParser;
use ZxFiles\Disk\SclParser;
use ZxFiles\Disk\TrdParser;
use ZxFiles\Exception\UnsupportedContainerException;
use ZxFiles\Tape\Tape;
use ZxFiles\Tape\TapeImageParser;
use ZxFiles\Tape\TapParser;
use ZxFiles\Tape\TzxParser;

/**
 * Entry point for callers that do not know which container they are holding: it picks the
 * parser by file extension, falling back to signature detection for the formats that have one.
 */
final readonly class ContainerReader
{
    /** @var array<string, DiskImageParser|TapeImageParser> */
    private array $parsersByExtension;

    public function __construct(
        private TrdParser $trdParser = new TrdParser(),
        private SclParser $sclParser = new SclParser(),
        private TapParser $tapParser = new TapParser(),
        private TzxParser $tzxParser = new TzxParser(),
    ) {
        $this->parsersByExtension = [
            'trd' => $this->trdParser,
            'scl' => $this->sclParser,
            'tap' => $this->tapParser,
            'tzx' => $this->tzxParser,
        ];
    }

    #[\NoDiscard]
    public function readFile(string $path): Disk|Tape
    {
        $binary = Binary::fromFile($path);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $parser = $this->parsersByExtension[$extension] ?? $this->detect($binary);

        if ($parser === null) {
            throw UnsupportedContainerException::forPath($path);
        }

        return $parser->parse($binary);
    }

    #[\NoDiscard]
    public function read(Binary $binary): Disk|Tape
    {
        $parser = $this->detect($binary);
        if ($parser === null) {
            throw UnsupportedContainerException::forPath('<binary>');
        }

        return $parser->parse($binary);
    }

    private function detect(Binary $binary): DiskImageParser|TapeImageParser|null
    {
        foreach ([$this->sclParser, $this->tzxParser, $this->trdParser] as $parser) {
            if ($parser->supports($binary)) {
                return $parser;
            }
        }

        return null;
    }
}
