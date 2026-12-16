<?php

declare(strict_types=1);

namespace App\Tests\Core;

use App\Core\Catalogue\CatalogueLoader;
use App\Core\Catalogue\InvalidCatalogue;
use App\Core\FxChain\UntranslatableToneSheet;
use App\Core\Output\OutputProducer;
use App\Core\ToneSheet\Gear;
use App\Core\ToneSheet\Song;
use App\Core\ToneSheet\ToneSheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Main test point: a tone sheet and the versioned catalogue produce the FX chain, the recipe and the script.
 * The test catalogue (tests/Fixtures/catalog) is a copy of the first catalogue and of its provisional surveys:
 * expected normalized values are read by hand in those surveys, so replacing the real surveys does not change this test.
 */
final class ToneOutputTest extends TestCase
{
    private OutputProducer $producer;

    protected function setUp(): void
    {
        $this->producer = new OutputProducer(CatalogueLoader::fromDirectory(dirname(__DIR__).'/Fixtures/catalog'));
    }

    public function testAnAmpIsEmulatedByItsPluginWithEachSettingConvertedThroughTheSurvey(): void
    {
        $output = $this->producer->produce(new ToneSheet(
            new Song('kiss-detroit-rock-city', 'Kiss', 'Detroit Rock City'),
            amp: new Gear('ampeg-svt', ['gain' => 4, 'bass' => 6, 'midrange' => 5, 'treble' => 7]),
        ));

        $steps = $output->fxChain->steps;
        self::assertCount(1, $steps);
        self::assertSame('blue-cat-free-amp', $steps[0]->plugin->id);
        self::assertSame([
            '2:2' => 1.0,  // Model: Classic Bass, last notch
            '3:3' => 0.4,  // Drive 4.0
            '4:4' => 0.6,  // Bass 2.4 dB
            '5:5' => 0.5,  // Mid 0.0 dB
            '6:6' => 0.7,  // Treble 4.8 dB
        ], $this->normalizedByIdent($steps[0]->parameters));

        $recipeStep = $output->recipe->steps[0];
        self::assertSame("Blue Cat's Free Amp", $recipeStep->pluginName);
        self::assertSame('Ampeg SVT', $recipeStep->gearName);
        self::assertSame([
            'Model' => 'Classic Bass',
            'Drive' => '4.0',
            'Bass' => '2.4 dB',
            'Mid' => '0.0 dB',
            'Treble' => '4.8 dB',
        ], $this->valueByLabel($recipeStep->settings));

        self::assertScriptContainsInOrder([
            'local track = reaper.GetSelectedTrack(0, 0)',
            'fx = add_fx(track, {"VST3: Blue Cat\'s Free Amp (Blue Cat Audio)"})',
            'set_param(track, fx, "2:2", 1)',
            'set_param(track, fx, "3:3", 0.4)',
            'set_param(track, fx, "4:4", 0.6)',
            'set_param(track, fx, "5:5", 0.5)',
            'set_param(track, fx, "6:6", 0.7)',
        ], $output->script);
        self::assertStringContainsString('reaper.TrackFX_GetParamFromIdent(track, fx, ident)', $output->script);
        self::assertStringContainsString('reaper.TrackFX_SetParamNormalized(track, fx, param, value)', $output->script);
    }

    public function testTheChainRunsAmpThenCabinetEqThenStudioProcessingWithNonLinearScalesReadFromTheSurvey(): void
    {
        $output = $this->producer->produce(new ToneSheet(
            new Song('kiss-detroit-rock-city', 'Kiss', 'Detroit Rock City'),
            studio: [new Gear('studio-eq', ['low_db' => 3, 'mid_db' => -2])],
            cabinet: new Gear('ampeg-810e'),
            amp: new Gear('ampeg-svt'),
        ));

        $steps = $output->fxChain->steps;
        self::assertSame(['ampeg-svt', 'ampeg-810e', 'studio-eq'], array_map(static fn ($step): string => $step->emulates->id, $steps));

        // ReaEQ: 100 Hz is its default low shelf frequency, surveyed as 0.226999; gains are not linear.
        $cabinet = $steps[1]->parameters;
        self::assertSame(['3', '4', '9', '10'], array_map(static fn ($parameter): string => $parameter->ident, $cabinet));
        self::assertEqualsWithDelta(0.227, self::normalizedOf($cabinet, '3'), 0.0001);     // 100 Hz, log between 82.6 Hz and 117.7 Hz
        self::assertEqualsWithDelta(0.354167, self::normalizedOf($cabinet, '4'), 0.000001); // 3 dB between 2.9 dB (0.35) and 4.1 dB (0.4)
        self::assertEqualsWithDelta(0.747287, self::normalizedOf($cabinet, '9'), 0.00001);  // 4000 Hz, log between 2860.6 Hz and 4077.7 Hz
        self::assertEqualsWithDelta(0.066667, self::normalizedOf($cabinet, '10'), 0.000001); // -12 dB between -14 dB (0.05) and -8 dB (0.1)

        $studio = $steps[2]->parameters;
        self::assertEqualsWithDelta(0.354167, self::normalizedOf($studio, '1'), 0.000001); // low +3 dB
        self::assertEqualsWithDelta(0.198, self::normalizedOf($studio, '4'), 0.000001);    // mid -2 dB between -4.4 dB (0.15) and -1.9 dB (0.2)
        self::assertEqualsWithDelta(0.25, self::normalizedOf($studio, '10'), 0.000001);    // high: catalogue default, 0 dB
        self::assertEqualsWithDelta(0.52029, self::normalizedOf($studio, '3'), 0.00001);   // 800 Hz, log between 692.8 Hz and 987.6 Hz

        self::assertSame(['Ampeg SVT', 'Ampeg 8x10 cabinet', 'Studio EQ'], array_map(static fn ($step): string => $step->gearName, $output->recipe->steps));
        self::assertSame([
            'Band 1 frequency' => '100.0 Hz',
            'Band 1 gain' => '3.0 dB',
            'High shelf frequency' => '4000.0 Hz',
            'High shelf gain' => '-12.0 dB',
        ], $this->valueByLabel($output->recipe->steps[1]->settings));
        self::assertTrue($output->recipe->hasProvisionalSurvey());

        self::assertScriptContainsInOrder([
            '-- Warning: some values come from provisional plugin surveys, not yet measured in REAPER.',
            '-- 1. Blue Cat\'s Free Amp (emulates Ampeg SVT)',
            '-- 2. ReaEQ (emulates Ampeg 8x10 cabinet)',
            'fx = add_fx(track, {"VST: ReaEQ (Cockos)"})',
            'set_param(track, fx, "10", 0.066667)',
            '-- 3. ReaEQ (emulates Studio EQ)',
            'reaper.Undo_BeginBlock()',
            'reaper.Undo_EndBlock("Rumblecast: Kiss - Detroit Rock City", -1)',
        ], $output->script);
    }

    /**
     * @return iterable<string, array{ToneSheet, string}>
     */
    public static function untranslatableToneSheets(): iterable
    {
        $song = new Song('kiss-detroit-rock-city', 'Kiss', 'Detroit Rock City');

        yield 'gear absent from the catalogue' => [new ToneSheet($song, amp: new Gear('fender-bassman')), 'Gear "fender-bassman" is not in the catalogue.'];
        yield 'setting outside the gear scale' => [new ToneSheet($song, amp: new Gear('ampeg-svt', ['treble' => 11])), 'Setting "treble" of "ampeg-svt" must be between 0 and 10.'];
        yield 'setting unknown to the catalogue' => [new ToneSheet($song, amp: new Gear('ampeg-svt', ['ultra_hi' => 1])), 'Gear "ampeg-svt" has no setting "ultra_hi" in the catalogue.'];
        yield 'gear in the wrong place of the chain' => [new ToneSheet($song, cabinet: new Gear('ampeg-svt')), 'Gear "ampeg-svt" belongs to the amp category, not to the cabinet category.'];
    }

    #[DataProvider('untranslatableToneSheets')]
    public function testAToneSheetTheCatalogueCannotTranslateIsRefused(ToneSheet $toneSheet, string $reason): void
    {
        $this->expectException(UntranslatableToneSheet::class);
        $this->expectExceptionMessage($reason);

        $this->producer->produce($toneSheet);
    }

    public function testACatalogueValueAbsentFromThePluginSurveyIsRefusedAtLoadTime(): void
    {
        $directory = sys_get_temp_dir().'/rumblecast-catalogue-'.bin2hex(random_bytes(4));
        mkdir($directory.'/releves', recursive: true);
        $catalogueDirectory = dirname(__DIR__).'/Fixtures/catalog';
        copy($catalogueDirectory.'/releves/vst3-blue-cat-s-free-amp-blue-cat-audio.json', $directory.'/releves/vst3-blue-cat-s-free-amp-blue-cat-audio.json');
        copy($catalogueDirectory.'/releves/vst-reaeq-cockos.json', $directory.'/releves/vst-reaeq-cockos.json');
        $catalogue = (string) file_get_contents($catalogueDirectory.'/catalogue.json');
        file_put_contents($directory.'/catalogue.json', str_replace('"model": "Classic Bass"', '"model": "Bass Supreme"', $catalogue));

        $this->expectException(InvalidCatalogue::class);
        $this->expectExceptionMessage('Value "Bass Supreme" is never displayed by parameter "Model" (2:2).');

        try {
            CatalogueLoader::fromDirectory($directory);
        } finally {
            array_map(unlink(...), [...(glob($directory.'/releves/*') ?: []), $directory.'/catalogue.json']);
            rmdir($directory.'/releves');
            rmdir($directory);
        }
    }

    /**
     * @param list<\App\Core\FxChain\ParameterSetting> $parameters
     *
     * @return array<string, float>
     */
    private function normalizedByIdent(array $parameters): array
    {
        $result = [];
        foreach ($parameters as $parameter) {
            $result[$parameter->ident] = $parameter->normalized;
        }

        return $result;
    }

    /**
     * @param list<\App\Core\FxChain\ParameterSetting> $parameters
     */
    private static function normalizedOf(array $parameters, string $ident): float
    {
        foreach ($parameters as $parameter) {
            if ($parameter->ident === $ident) {
                return $parameter->normalized;
            }
        }
        self::fail(sprintf('No parameter %s.', $ident));
    }

    /**
     * @param list<\App\Core\Recipe\RecipeSetting> $settings
     *
     * @return array<string, string>
     */
    private function valueByLabel(array $settings): array
    {
        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->label] = $setting->value;
        }

        return $result;
    }

    /**
     * @param list<string> $expectedLines
     */
    private static function assertScriptContainsInOrder(array $expectedLines, string $script): void
    {
        $offset = 0;
        foreach ($expectedLines as $line) {
            $position = strpos($script, $line, $offset);
            self::assertNotFalse($position, sprintf("Line not found after offset %d: %s\n\n%s", $offset, $line, $script));
            $offset = $position + strlen($line);
        }
    }
}
