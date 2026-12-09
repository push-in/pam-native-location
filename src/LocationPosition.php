<?php

declare(strict_types=1);

namespace Pam\Native\Location;

final readonly class LocationPosition
{
    /**
     * @param bool $precise Whether the user allowed precise location (Android
     *     ACCESS_FINE_LOCATION granted, iOS full accuracy). False: the system handed
     *     out an approximate position, a few kilometres wide (see `$accuracy`).
     */
    public function __construct(
        public float $latitude,
        public float $longitude,
        public float $accuracy,
        public float $altitude,
        public float $speed,
        public float $bearing,
        public int $timestamp,
        public bool $precise = true,
    ) {
    }
}
