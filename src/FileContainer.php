<?php

declare(strict_types=1);

namespace ZxFiles;

/**
 * Anything a parser produces: a view of the files a container holds. How those bytes are
 * laid out on the media is an implementation detail of the parser that read them.
 */
interface FileContainer
{
    public string $label { get; }
    public Directory $root { get; }

    /**
     * Every file in the container, across all directories, in container order.
     *
     * @return list<File>
     */
    public function files(): array;
}
