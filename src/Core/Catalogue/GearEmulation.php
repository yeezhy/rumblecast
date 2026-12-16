<?php

declare(strict_types=1);

namespace App\Core\Catalogue;

/**
 * A gear covered by the catalogue: the plugin that emulates it and how its settings become plugin parameters.
 */
final readonly class GearEmulation
{
    /**
     * @param array<string, float|string>           $fixed    plugin parameter id => value on the plugin scale
     * @param array<string, GearSettingConversion> $settings gear setting name => conversion
     */
    public function __construct(
        public string $id,
        public string $name,
        public GearCategory $category,
        public Plugin $plugin,
        public array $fixed,
        public array $settings,
    ) {
    }
}
