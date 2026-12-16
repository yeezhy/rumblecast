<?php

declare(strict_types=1);

namespace App\Core\Output;

use App\Core\FxChain\FxChain;
use App\Core\Recipe\Recipe;

final readonly class Output
{
    /**
     * @param string $script Lua ReaScript that builds the FX chain on the selected track
     */
    public function __construct(
        public FxChain $fxChain,
        public Recipe $recipe,
        public string $script,
    ) {
    }
}
