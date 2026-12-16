<?php

declare(strict_types=1);

namespace App\Core\ToneSheet;

/**
 * A piece of gear used on the song, with its settings on the gear's own scale (for example a knob from 0 to 10).
 */
final readonly class Gear
{
    /**
     * @param array<string, int|float> $settings
     */
    public function __construct(
        public string $id,
        public array $settings = [],
    ) {
    }
}
