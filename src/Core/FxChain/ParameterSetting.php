<?php

declare(strict_types=1);

namespace App\Core\FxChain;

final readonly class ParameterSetting
{
    /**
     * @param string $ident      stable identifier of the parameter in REAPER (TrackFX_GetParamIdent)
     * @param float  $normalized value to give to TrackFX_SetParamNormalized
     * @param string $display    value as the plugin displays it
     */
    public function __construct(
        public string $ident,
        public string $label,
        public float $normalized,
        public string $display,
    ) {
    }
}
