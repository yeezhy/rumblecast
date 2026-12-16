<?php

declare(strict_types=1);

namespace App\Core\FxChain;

use App\Core\Catalogue\Catalogue;
use App\Core\Catalogue\GearCategory;
use App\Core\Catalogue\GearEmulation;
use App\Core\ToneSheet\Gear;
use App\Core\ToneSheet\ToneSheet;

/**
 * Translates a tone sheet into an FX chain with the catalogue, without any LLM (ADR 0002).
 */
final readonly class Translator
{
    public function __construct(
        private Catalogue $catalogue,
    ) {
    }

    public function translate(ToneSheet $toneSheet): FxChain
    {
        $steps = [];
        foreach ($toneSheet->pedals as $pedal) {
            $steps[] = $this->step($pedal, GearCategory::Pedal);
        }
        if (null !== $toneSheet->amp) {
            $steps[] = $this->step($toneSheet->amp, GearCategory::Amp);
        }
        if (null !== $toneSheet->cabinet) {
            $steps[] = $this->step($toneSheet->cabinet, GearCategory::Cabinet);
        }
        foreach ($toneSheet->studio as $processing) {
            $steps[] = $this->step($processing, GearCategory::Studio);
        }

        return new FxChain($steps);
    }

    private function step(Gear $gear, GearCategory $category): FxStep
    {
        $emulation = $this->catalogue->emulationOf($gear->id)
            ?? throw new UntranslatableToneSheet(sprintf('Gear "%s" is not in the catalogue.', $gear->id));
        if ($emulation->category !== $category) {
            throw new UntranslatableToneSheet(sprintf('Gear "%s" belongs to the %s category, not to the %s category.', $gear->id, $emulation->category->value, $category->value));
        }

        /** @var array<string, float|string> $values plugin parameter id => value on the plugin scale */
        $values = $emulation->fixed;
        foreach ($emulation->settings as $name => $conversion) {
            $gearValue = (float) ($gear->settings[$name] ?? $conversion->default);
            if (!$conversion->accepts($gearValue)) {
                throw new UntranslatableToneSheet(sprintf('Setting "%s" of "%s" must be between %s and %s.', $name, $gear->id, $conversion->min, $conversion->max));
            }
            $values[$conversion->parameter] = $conversion->pluginValue($gearValue);
        }
        $unknown = array_diff(array_keys($gear->settings), array_keys($emulation->settings));
        if ([] !== $unknown) {
            throw new UntranslatableToneSheet(sprintf('Gear "%s" has no setting "%s" in the catalogue.', $gear->id, implode('", "', $unknown)));
        }

        return new FxStep($emulation->plugin, $emulation, $this->parameters($emulation, $values));
    }

    /**
     * @param array<string, float|string> $values
     *
     * @return list<ParameterSetting>
     */
    private function parameters(GearEmulation $emulation, array $values): array
    {
        $parameters = [];
        // The order of the plugin's parameters in the catalogue gives a stable order to the script and the recipe.
        foreach ($emulation->plugin->parameters as $parameterId => $parameter) {
            if (!array_key_exists($parameterId, $values)) {
                continue;
            }
            $value = $values[$parameterId];
            $parameters[] = new ParameterSetting(
                $parameter->survey->ident,
                $parameter->label,
                $parameter->survey->normalizedFor($value),
                $parameter->survey->format($value),
            );
        }

        return $parameters;
    }
}
