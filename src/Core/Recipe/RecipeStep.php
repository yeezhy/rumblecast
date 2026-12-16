<?php

declare(strict_types=1);

namespace App\Core\Recipe;

final readonly class RecipeStep
{
    /**
     * @param list<RecipeSetting> $settings
     * @param bool                $provisional true when the plugin survey was not measured in REAPER
     */
    public function __construct(
        public string $pluginName,
        public string $gearName,
        public array $settings,
        public bool $provisional,
    ) {
    }
}
