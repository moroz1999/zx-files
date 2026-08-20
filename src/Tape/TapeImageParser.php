<?php

declare(strict_types=1);

namespace ZxFiles\Tape;

use ZxFiles\Binary\Binary;
use ZxFiles\Exception\InvalidContainerException;

interface TapeImageParser
{
    public function supports(Binary $binary): bool;

    /**
     * @throws InvalidContainerException when the binary is not this container at all
     */
    #[\NoDiscard]
    public function parse(Binary $binary): Tape;
}
