<?php

declare(strict_types=1);

namespace App\Core\Catalogue;

final readonly class Plugin
{
    /**
     * @param non-empty-list<string>          $reaperNames names to try in REAPER, in order
     * @param array<string, PluginParameter> $parameters  by catalogue parameter id
     * @param bool                            $provisional true when the survey was not measured in REAPER
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $reaperNames,
        public string $downloadUrl,
        public bool $provisional,
        public array $parameters,
    ) {
    }

    public function parameter(string $id): PluginParameter
    {
        return $this->parameters[$id] ?? throw new InvalidCatalogue(sprintf('Plugin "%s" has no parameter "%s".', $this->id, $id));
    }
}
