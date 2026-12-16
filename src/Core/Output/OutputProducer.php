<?php

declare(strict_types=1);

namespace App\Core\Output;

use App\Core\Catalogue\Catalogue;
use App\Core\FxChain\Translator;
use App\Core\ReaScript\ReaScript;
use App\Core\Recipe\Recipe;
use App\Core\ToneSheet\ToneSheet;

/**
 * Produces what the user receives for a tone sheet: the FX chain, its recipe and its script.
 */
final readonly class OutputProducer
{
    private Translator $translator;

    public function __construct(Catalogue $catalogue)
    {
        $this->translator = new Translator($catalogue);
    }

    public function produce(ToneSheet $toneSheet): Output
    {
        $fxChain = $this->translator->translate($toneSheet);

        return new Output($fxChain, Recipe::describe($fxChain, $toneSheet->song), ReaScript::generate($fxChain, $toneSheet->song));
    }
}
