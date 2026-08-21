<?php

declare(strict_types=1);

namespace ZxFiles\Mgt;

/**
 * What a catalogue record says about the file behind it, once the system that wrote the disk
 * has been recognised. The concrete type carries the rest: a GDOS file has a ZX Spectrum
 * header, a SAM file a page and an address instead.
 */
interface MgtFileInfo
{
    public string $label { get; }

    /**
     * Length of the file as stored, its header included, or null when the type declares no
     * length at all and the allocation is all there is to go by.
     */
    public ?int $declaredLength { get; }

    /** Bytes in front of the payload: a file header, where the type has one. */
    public int $headerLength { get; }
}
