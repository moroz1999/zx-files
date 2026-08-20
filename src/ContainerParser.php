<?php

declare(strict_types=1);

namespace ZxFiles;

use ZxFiles\Binary\Binary;
use ZxFiles\Detection\Detection;
use ZxFiles\Exception\InvalidContainerException;

/**
 * One parser per container format. A parser reports what it found in a given binary, so
 * detection needs no central table of formats.
 */
interface ContainerParser
{
    public ContainerFormat $format { get; }

    /**
     * What this binary turned out to be, or null when the parser does not recognise it.
     */
    public function detect(Binary $binary): ?Detection;

    /**
     * @throws InvalidContainerException when the binary is not this container at all
     */
    #[\NoDiscard]
    public function parse(Binary $binary): FileContainer;
}
