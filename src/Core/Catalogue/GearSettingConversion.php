<?php

declare(strict_types=1);

namespace App\Core\Catalogue;

/**
 * Converts a setting of the real gear (a knob on its own scale) into a value on the scale displayed by the plugin.
 */
final readonly class GearSettingConversion
{
    public function __construct(
        public float $min,
        public float $max,
        public float $default,
        public string $parameter,
        public float $scaleMin,
        public float $scaleMax,
    ) {
    }

    public function pluginValue(float $gearValue): float
    {
        return $this->scaleMin + ($gearValue - $this->min) / ($this->max - $this->min) * ($this->scaleMax - $this->scaleMin);
    }

    public function accepts(float $gearValue): bool
    {
        return $gearValue >= $this->min && $gearValue <= $this->max;
    }
}
