<?php

declare(strict_types=1);

namespace ZxFiles\Disk;

use ZxFiles\Binary\Binary;
use ZxFiles\Exception\InvalidContainerException;

interface DiskImageParser
{
    public function supports(Binary $binary): bool;

    /**
     * @throws InvalidContainerException when the binary is not this container at all
     */
    #[\NoDiscard]
    public function parse(Binary $binary): Disk;
}
