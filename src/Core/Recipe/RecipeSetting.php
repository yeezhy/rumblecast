<?php

declare(strict_types=1);

namespace App\Core\Recipe;

final readonly class RecipeSetting
{
    /**
     * @param string $value value on the plugin's own scale, as the plugin displays it
     */
    public function __construct(
        public string $label,
        public string $value,
    ) {
    }
}
