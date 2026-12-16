<?php

declare(strict_types=1);

namespace App\Core\Recipe;

use App\Core\FxChain\FxChain;
use App\Core\ToneSheet\Song;

final readonly class Recipe
{
    /**
     * @param list<RecipeStep> $steps
     */
    public function __construct(
        public Song $song,
        public array $steps,
    ) {
    }

    public static function describe(FxChain $fxChain, Song $song): self
    {
        $steps = [];
        foreach ($fxChain->steps as $step) {
            $settings = [];
            foreach ($step->parameters as $parameter) {
                $settings[] = new RecipeSetting($parameter->label, $parameter->display);
            }
            $steps[] = new RecipeStep($step->plugin->name, $step->emulates->name, $settings, $step->plugin->provisional);
        }

        return new self($song, $steps);
    }

    public function hasProvisionalSurvey(): bool
    {
        foreach ($this->steps as $step) {
            if ($step->provisional) {
                return true;
            }
        }

        return false;
    }
}
