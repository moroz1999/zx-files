<?php

declare(strict_types=1);

namespace ZxFiles\Detection;

use ZxFiles\ContainerFormat;
use ZxFiles\Directory;
use ZxFiles\File;
use ZxFiles\FileContainer;
use ZxFiles\Platform;
use ZxFiles\System;

/**
 * What a container turned out to be, and what it holds.
 */
final readonly class DetectedContainer
{
    public function __construct(
        public Platform $platform,
        public System $system,
        public ContainerFormat $format,
        public FileContainer $container,
        public Confidence $confidence,
    ) {
    }

    public function root(): Directory
    {
        return $this->container->root;
    }

    /**
     * @return list<File>
     */
    public function files(): array
    {
        return $this->container->files();
    }

    public function label(): string
    {
        return $this->container->label;
    }

    public function describe(): string
    {
        return sprintf(
            '%s, %s, %s',
            $this->platform->label(),
            $this->system->label(),
            $this->format->label(),
        );
    }
}
