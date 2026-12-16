<?php

declare(strict_types=1);

namespace App\Core\Catalogue;

final readonly class Catalogue
{
    /**
     * @param array<string, Plugin>        $plugins
     * @param array<string, GearEmulation> $gear
     */
    public function __construct(
        public array $plugins,
        public array $gear,
    ) {
    }

    public function emulationOf(string $gearId): ?GearEmulation
    {
        return $this->gear[$gearId] ?? null;
    }
}
