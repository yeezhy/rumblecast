<?php

declare(strict_types=1);

namespace App\Core\FxChain;

use App\Core\Catalogue\GearEmulation;
use App\Core\Catalogue\Plugin;

final readonly class FxStep
{
    /**
     * @param list<ParameterSetting> $parameters
     */
    public function __construct(
        public Plugin $plugin,
        public GearEmulation $emulates,
        public array $parameters,
    ) {
    }
}
