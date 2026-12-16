<?php

declare(strict_types=1);

namespace App\Core\FxChain;

final readonly class FxChain
{
    /**
     * @param list<FxStep> $steps in signal order
     */
    public function __construct(
        public array $steps,
    ) {
    }
}
