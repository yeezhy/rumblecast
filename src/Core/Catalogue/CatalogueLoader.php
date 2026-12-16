<?php

declare(strict_types=1);

namespace App\Core\Catalogue;

/**
 * Loads the versioned catalogue (catalogue.json) and the plugin surveys it relies on (releves/*.json).
 * Every value of the catalogue is checked against the surveys, so a mistake fails at load time.
 */
final class CatalogueLoader
{
    public static function fromDirectory(string $directory): Catalogue
    {
        $data = self::readJson($directory.'/catalogue.json');
        if ('rumblecast-catalogue' !== ($data['format'] ?? null) || 1 !== ($data['version'] ?? null)) {
            throw new InvalidCatalogue('catalogue.json: expected format "rumblecast-catalogue" version 1.');
        }

        $plugins = [];
        foreach (self::map($data, 'plugins', 'catalogue.json') as $id => $plugin) {
            $plugins[$id] = self::plugin($id, $plugin, $directory.'/releves');
        }

        $gear = [];
        foreach (self::map($data, 'gear', 'catalogue.json') as $id => $emulation) {
            $gear[$id] = self::gearEmulation($id, $emulation, $plugins);
        }

        return new Catalogue($plugins, $gear);
    }

    /**
     * @param array<mixed> $data
     */
    private static function plugin(string $id, array $data, string $surveyDirectory): Plugin
    {
        $context = sprintf('plugin "%s"', $id);
        $surveyFile = self::string($data, 'survey', $context);
        $survey = self::readJson($surveyDirectory.'/'.$surveyFile);
        if ('rumblecast-releve' !== ($survey['format'] ?? null) || 1 !== ($survey['version'] ?? null)) {
            throw new InvalidCatalogue(sprintf('%s: expected format "rumblecast-releve" version 1.', $surveyFile));
        }

        $surveyed = [];
        foreach (self::list($survey, 'parameters', $surveyFile) as $parameter) {
            $surveyed[self::string($parameter, 'ident', $surveyFile)] = self::surveyedParameter($parameter, $surveyFile);
        }

        $reaperNames = [];
        foreach (self::list($data, 'reaper_names', $context, allowScalars: true) as $name) {
            if (!is_string($name)) {
                throw new InvalidCatalogue(sprintf('%s: "reaper_names" must list strings.', $context));
            }
            $reaperNames[] = $name;
        }
        $surveyedName = self::string(is_array($survey['plugin'] ?? null) ? $survey['plugin'] : [], 'name', $surveyFile.', plugin');
        if ([] === $reaperNames || !in_array($surveyedName, $reaperNames, true)) {
            throw new InvalidCatalogue(sprintf('%s: "reaper_names" must include the surveyed name "%s".', $context, $surveyedName));
        }

        $parameters = [];
        foreach (self::map($data, 'parameters', $context) as $parameterId => $parameter) {
            $ident = self::string($parameter, 'ident', $context);
            $parameters[$parameterId] = new PluginParameter(
                self::string($parameter, 'label', $context),
                $surveyed[$ident] ?? throw new InvalidCatalogue(sprintf('%s: parameter "%s" has ident "%s", absent from %s.', $context, $parameterId, $ident, $surveyFile)),
            );
        }

        return new Plugin(
            $id,
            self::string($data, 'name', $context),
            $reaperNames,
            self::string($data, 'download_url', $context),
            true === ($survey['provisional'] ?? false),
            $parameters,
        );
    }

    /**
     * @param array<mixed> $data
     */
    private static function surveyedParameter(array $data, string $surveyFile): SurveyedParameter
    {
        $positions = [];
        foreach (self::list($data, 'values', $surveyFile) as $position) {
            $normalized = $position['normalized'] ?? null;
            $display = $position['display'] ?? null;
            if (!is_int($normalized) && !is_float($normalized) || !is_string($display)) {
                throw new InvalidCatalogue(sprintf('%s: each position needs a numeric "normalized" and a string "display".', $surveyFile));
            }
            $positions[] = ['normalized' => (float) $normalized, 'display' => $display];
        }
        $step = $data['step'] ?? null;

        return new SurveyedParameter(
            self::string($data, 'ident', $surveyFile),
            self::string($data, 'name', $surveyFile),
            is_int($step) || is_float($step) ? (float) $step : null,
            $positions,
        );
    }

    /**
     * @param array<mixed>          $data
     * @param array<string, Plugin> $plugins
     */
    private static function gearEmulation(string $id, array $data, array $plugins): GearEmulation
    {
        $context = sprintf('gear "%s"', $id);
        $pluginId = self::string($data, 'plugin', $context);
        $plugin = $plugins[$pluginId] ?? throw new InvalidCatalogue(sprintf('%s: unknown plugin "%s".', $context, $pluginId));
        $category = GearCategory::tryFrom(self::string($data, 'category', $context))
            ?? throw new InvalidCatalogue(sprintf('%s: unknown category.', $context));

        $fixed = [];
        $fixedData = $data['fixed'] ?? [];
        if (!is_array($fixedData)) {
            throw new InvalidCatalogue(sprintf('%s: "fixed" must be an object.', $context));
        }
        foreach ($fixedData as $parameterId => $value) {
            $parameterId = (string) $parameterId;
            if (!is_string($value) && !is_int($value) && !is_float($value)) {
                throw new InvalidCatalogue(sprintf('%s: fixed value of "%s" must be a number or a string.', $context, $parameterId));
            }
            $value = is_string($value) ? $value : (float) $value;
            $plugin->parameter($parameterId)->survey->normalizedFor($value);
            $fixed[$parameterId] = $value;
        }

        $settings = [];
        foreach (self::map($data, 'settings', $context) as $name => $setting) {
            $settingContext = sprintf('%s, setting "%s"', $context, $name);
            [$min, $max] = self::range($setting, 'range', $settingContext);
            $parameterId = self::string($setting, 'parameter', $settingContext);
            [$scaleMin, $scaleMax] = isset($setting['scale']) ? self::range($setting, 'scale', $settingContext) : [$min, $max];
            $default = $setting['default'] ?? null;
            if (!is_int($default) && !is_float($default)) {
                throw new InvalidCatalogue(sprintf('%s: "default" must be a number.', $settingContext));
            }
            $conversion = new GearSettingConversion($min, $max, (float) $default, $parameterId, $scaleMin, $scaleMax);
            if (!$conversion->accepts($conversion->default)) {
                throw new InvalidCatalogue(sprintf('%s: "default" is outside "range".', $settingContext));
            }
            $survey = $plugin->parameter($parameterId)->survey;
            $survey->normalizedFor($scaleMin);
            $survey->normalizedFor($scaleMax);
            $settings[$name] = $conversion;
        }

        return new GearEmulation($id, self::string($data, 'name', $context), $category, $plugin, $fixed, $settings);
    }

    /**
     * @return array<mixed>
     */
    private static function readJson(string $path): array
    {
        $content = is_file($path) ? file_get_contents($path) : false;
        if (false === $content) {
            throw new InvalidCatalogue(sprintf('Cannot read %s.', $path));
        }
        try {
            $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidCatalogue(sprintf('%s is not valid JSON: %s', $path, $exception->getMessage()), previous: $exception);
        }
        if (!is_array($data)) {
            throw new InvalidCatalogue(sprintf('%s must contain a JSON object.', $path));
        }

        return $data;
    }

    /**
     * @param array<mixed> $data
     */
    private static function string(array $data, string $key, string $context): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || '' === $value) {
            throw new InvalidCatalogue(sprintf('%s: "%s" must be a non-empty string.', $context, $key));
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<string, array<mixed>>
     */
    private static function map(array $data, string $key, string $context): array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value)) {
            throw new InvalidCatalogue(sprintf('%s: "%s" must be an object.', $context, $key));
        }
        $result = [];
        foreach ($value as $itemKey => $item) {
            if (!is_array($item)) {
                throw new InvalidCatalogue(sprintf('%s: each entry of "%s" must be an object.', $context, $key));
            }
            $result[(string) $itemKey] = $item;
        }

        return $result;
    }

    /**
     * @param array<mixed> $data
     *
     * @return ($allowScalars is true ? list<mixed> : list<array<mixed>>)
     */
    private static function list(array $data, string $key, string $context, bool $allowScalars = false): array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidCatalogue(sprintf('%s: "%s" must be a list.', $context, $key));
        }
        if (!$allowScalars) {
            foreach ($value as $item) {
                if (!is_array($item)) {
                    throw new InvalidCatalogue(sprintf('%s: each item of "%s" must be an object.', $context, $key));
                }
            }
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     *
     * @return array{float, float}
     */
    private static function range(array $data, string $key, string $context): array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value) || 2 !== count($value)
            || !is_int($value[0] ?? null) && !is_float($value[0] ?? null)
            || !is_int($value[1] ?? null) && !is_float($value[1] ?? null)
            || $value[0] == $value[1]) {
            throw new InvalidCatalogue(sprintf('%s: "%s" must be two different numbers.', $context, $key));
        }

        return [(float) $value[0], (float) $value[1]];
    }
}
