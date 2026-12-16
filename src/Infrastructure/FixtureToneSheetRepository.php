<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Core\ToneSheet\Gear;
use App\Core\ToneSheet\Song;
use App\Core\ToneSheet\ToneSheet;
use App\Core\ToneSheet\ToneSheetRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Reads hand-written tone sheets from fixtures/tone-sheets/{song id}.json, until investigations produce them.
 */
final readonly class FixtureToneSheetRepository implements ToneSheetRepository
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/fixtures/tone-sheets')]
        private string $directory,
    ) {
    }

    public function find(string $songId): ?ToneSheet
    {
        if (1 !== preg_match('/^[a-z0-9-]+$/', $songId)) {
            return null;
        }
        $path = $this->directory.'/'.$songId.'.json';
        if (!is_file($path)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_array($data['song'] ?? null)) {
            throw new \UnexpectedValueException(sprintf('%s: "song" is missing.', $path));
        }

        return new ToneSheet(
            new Song($songId, self::string($data['song'], 'artist', $path), self::string($data['song'], 'title', $path)),
            pedals: self::gearList($data['pedals'] ?? [], $path),
            amp: null === ($data['amp'] ?? null) ? null : self::gear($data['amp'], $path),
            cabinet: null === ($data['cabinet'] ?? null) ? null : self::gear($data['cabinet'], $path),
            studio: self::gearList($data['studio'] ?? [], $path),
        );
    }

    /**
     * @return list<Gear>
     */
    private static function gearList(mixed $data, string $path): array
    {
        if (!is_array($data)) {
            throw new \UnexpectedValueException(sprintf('%s: gear lists must be lists.', $path));
        }

        return array_values(array_map(static fn (mixed $gear): Gear => self::gear($gear, $path), $data));
    }

    private static function gear(mixed $data, string $path): Gear
    {
        if (!is_array($data) || !is_array($data['settings'] ?? [])) {
            throw new \UnexpectedValueException(sprintf('%s: each gear needs "gear" and "settings".', $path));
        }
        $settings = [];
        foreach ($data['settings'] ?? [] as $name => $value) {
            if (!is_int($value) && !is_float($value)) {
                throw new \UnexpectedValueException(sprintf('%s: setting "%s" must be a number.', $path, $name));
            }
            $settings[(string) $name] = $value;
        }

        return new Gear(self::string($data, 'gear', $path), $settings);
    }

    /**
     * @param array<mixed> $data
     */
    private static function string(array $data, string $key, string $path): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value)) {
            throw new \UnexpectedValueException(sprintf('%s: "%s" must be a string.', $path, $key));
        }

        return $value;
    }
}
