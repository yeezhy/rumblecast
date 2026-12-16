<?php

declare(strict_types=1);

namespace App\Core\ToneSheet;

/**
 * The result of the investigation on a song, in the bassist's vocabulary (never in plugins).
 */
final readonly class ToneSheet
{
    /**
     * @param list<Gear> $pedals in signal order
     * @param list<Gear> $studio studio processing, in signal order
     */
    public function __construct(
        public Song $song,
        public array $pedals = [],
        public ?Gear $amp = null,
        public ?Gear $cabinet = null,
        public array $studio = [],
    ) {
    }
}
