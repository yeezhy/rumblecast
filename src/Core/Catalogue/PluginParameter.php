<?php

declare(strict_types=1);

namespace App\Core\Catalogue;

final readonly class PluginParameter
{
    public function __construct(
        public string $label,
        public SurveyedParameter $survey,
    ) {
    }
}
