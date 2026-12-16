<?php

declare(strict_types=1);

namespace App\Core\Catalogue;

/**
 * A plugin parameter as measured by its survey: converts a value shown by the plugin into the normalized value to set.
 */
final readonly class SurveyedParameter
{
    /** @var list<array{normalized: float, value: float}> */
    private array $numericPositions;
    private string $unit;
    private int $decimals;

    /**
     * @param list<array{normalized: float, display: string}> $positions sorted by normalized value
     */
    public function __construct(
        public string $ident,
        public string $name,
        private ?float $step,
        private array $positions,
    ) {
        $numeric = [];
        $unit = '';
        $decimals = 0;
        foreach ($positions as $position) {
            if (1 !== preg_match('/^([+-]?\d+(?:\.(\d+))?)\s*(.*)$/', $position['display'], $matches)) {
                continue;
            }
            if ([] === $numeric) {
                $unit = $matches[3];
                $decimals = strlen($matches[2]);
            } elseif ($matches[3] !== $unit) {
                throw new InvalidCatalogue(sprintf('Parameter "%s" (%s) displays both "%s" and "%s": a survey must use one unit.', $name, $ident, $unit, $matches[3]));
            }
            $numeric[] = ['normalized' => $position['normalized'], 'value' => (float) $matches[1]];
        }
        $this->numericPositions = $numeric;
        $this->unit = $unit;
        $this->decimals = $decimals;
    }

    /**
     * @throws InvalidCatalogue when the value is not on the surveyed scale
     */
    public function normalizedFor(float|string $value): float
    {
        return is_string($value) ? $this->normalizedForLabel($value) : $this->normalizedForNumber($value);
    }

    public function format(float|string $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        $number = number_format($value, $this->decimals, '.', '');
        if ('-0' === rtrim(rtrim($number, '0'), '.')) {
            $number = substr($number, 1);
        }

        return '' === $this->unit ? $number : $number.' '.$this->unit;
    }

    private function normalizedForNumber(float $value): float
    {
        $count = count($this->numericPositions);
        for ($i = 1; $i < $count; ++$i) {
            $low = $this->numericPositions[$i - 1];
            $high = $this->numericPositions[$i];
            if ($value < min($low['value'], $high['value']) || $value > max($low['value'], $high['value'])) {
                continue;
            }
            if ($low['value'] === $high['value']) {
                return round($low['normalized'], 6);
            }
            // Frequencies are surveyed on a logarithmic scale: interpolating their logarithm follows the knob.
            $logarithmic = 'Hz' === $this->unit && $low['value'] > 0 && $value > 0;
            $ratio = $logarithmic
                ? log($value / $low['value']) / log($high['value'] / $low['value'])
                : ($value - $low['value']) / ($high['value'] - $low['value']);

            return round($low['normalized'] + $ratio * ($high['normalized'] - $low['normalized']), 6);
        }

        throw new InvalidCatalogue(sprintf('Value %s is outside the surveyed scale of parameter "%s" (%s).', $value, $this->name, $this->ident));
    }

    private function normalizedForLabel(string $label): float
    {
        $matching = array_values(array_filter($this->positions, static fn (array $position): bool => $position['display'] === $label));
        if ([] === $matching) {
            throw new InvalidCatalogue(sprintf('Value "%s" is never displayed by parameter "%s" (%s).', $label, $this->name, $this->ident));
        }
        if (null !== $this->step && $this->step > 0) {
            foreach ($matching as $position) {
                $notches = $position['normalized'] / $this->step;
                if (abs($notches - round($notches)) < 0.001) {
                    return $position['normalized'];
                }
            }
        }

        return $matching[intdiv(count($matching), 2)]['normalized'];
    }
}
